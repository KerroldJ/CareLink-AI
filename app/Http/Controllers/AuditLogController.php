<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Display the paginated audit trail for authorized administrators and campus staff.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AuditLog::class);

        /** @var User $actor */
        $actor = $request->user();
        $isAdmin = $actor->isAdmin();

        $search = trim((string) $request->string('search'));
        $action = trim((string) $request->string('action', 'all'));
        $role = trim((string) $request->string('role', 'all'));
        $requestedTenant = trim((string) $request->string('tenant_id', ''));

        $selectedTenantId = null;

        if ($isAdmin) {
            if ($requestedTenant === 'all') {
                $selectedTenantId = null;
            } elseif (is_numeric($requestedTenant)) {
                $selectedTenantId = (int) $requestedTenant;
            } else {
                $selectedTenantId = Tenant::current()?->getKey();
            }
        } else {
            $selectedTenantId = $actor->tenant_id;
        }

        $baseQuery = AuditLog::query()
            ->when(
                $selectedTenantId !== null,
                fn (Builder $query): Builder => $query->where('tenant_id', $selectedTenantId),
            );

        $validActionValues = array_map(
            static fn (AuditAction $case): string => $case->value,
            AuditAction::cases(),
        );
        $validRoleValues = UserRole::values();

        $normalizedAction = in_array($action, $validActionValues, true) ? $action : 'all';
        $normalizedRole = in_array($role, $validRoleValues, true) ? $role : 'all';

        $logs = (clone $baseQuery)
            ->with([
                'user' => fn ($query) => $query->select('id', 'name', 'email')->with('roles:id,name'),
                'impersonator:id,name,email',
                'tenant:id,name,code',
            ])
            ->when(
                $normalizedAction !== 'all',
                fn (Builder $query): Builder => $query->where('action', $normalizedAction),
            )
            ->when(
                $normalizedRole !== 'all',
                fn (Builder $query): Builder => $query->whereHas(
                    'user.roles',
                    fn (Builder $roleQuery): Builder => $roleQuery->where('name', $normalizedRole),
                ),
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.strtolower($search).'%';

                $query->where(function (Builder $nested) use ($like): void {
                    $nested
                        ->whereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(auditable_type, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(auditable_id, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', [$like])
                        ->orWhereHas('user', function (Builder $userQuery) use ($like): void {
                            $userQuery
                                ->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (AuditLog $log): array {
                $actorRole = $log->user?->primaryRole();
                $actorRoleEnum = $actorRole !== null ? UserRole::tryFrom($actorRole) : null;
                $actionEnum = AuditAction::tryFrom($log->action);

                return [
                    'id' => $log->id,
                    'action' => $log->action,
                    'action_label' => $actionEnum?->label() ?? ucfirst(str_replace('_', ' ', $log->action)),
                    'description' => $log->description,
                    'auditable_type' => $log->auditable_type !== null ? class_basename($log->auditable_type) : null,
                    'auditable_id' => $log->auditable_id,
                    'old_values' => $log->old_values,
                    'new_values' => $log->new_values,
                    'metadata' => $log->metadata,
                    'ip_address' => $log->ip_address,
                    'method' => $log->method,
                    'url' => $log->url,
                    'created_at' => $log->created_at?->toIso8601String(),
                    'created_at_human' => $log->created_at?->diffForHumans(),
                    'user' => $log->user !== null
                        ? [
                            'id' => $log->user->id,
                            'name' => $log->user->name,
                            'email' => $log->user->email,
                            'role' => $actorRole,
                            'role_label' => $actorRoleEnum?->label() ?? 'User',
                        ]
                        : null,
                    'impersonator' => $log->impersonator !== null
                        ? [
                            'id' => $log->impersonator->id,
                            'name' => $log->impersonator->name,
                            'email' => $log->impersonator->email,
                        ]
                        : null,
                    'tenant' => $log->tenant !== null
                        ? [
                            'id' => $log->tenant->id,
                            'name' => $log->tenant->name,
                            'code' => $log->tenant->code,
                        ]
                        : null,
                ];
            });

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'created' => (clone $baseQuery)->where('action', AuditAction::Created->value)->count(),
            'updated' => (clone $baseQuery)->where('action', AuditAction::Updated->value)->count(),
            'deleted' => (clone $baseQuery)->where('action', AuditAction::Deleted->value)->count(),
        ];

        $actionOptions = array_map(
            static fn (AuditAction $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            AuditAction::cases(),
        );

        $roleOptions = array_map(
            static fn (UserRole $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            UserRole::cases(),
        );

        $campuses = $isAdmin
            ? Tenant::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
                ->map(fn (Tenant $tenant): array => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'code' => $tenant->code,
                ])
                ->all()
            : [];

        return Inertia::render('audit-logs/Index', [
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'action' => $normalizedAction,
                'role' => $normalizedRole,
                'tenant_id' => $selectedTenantId !== null ? (string) $selectedTenantId : 'all',
            ],
            'stats' => $stats,
            'actionOptions' => $actionOptions,
            'roleOptions' => $roleOptions,
            'campuses' => $campuses,
            'canFilterByCampus' => $isAdmin,
        ]);
    }
}
