<?php

namespace App\Http\Controllers;

use App\Enums\SchoolLevel;
use App\Enums\UserRole;
use App\Http\Middleware\ResolveCurrentTenant;
use App\Http\Requests\Tenants\StoreTenantRequest;
use App\Http\Requests\Tenants\UpdateTenantRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Display the school campuses directory.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Tenant::class);

        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');

        $tenants = Tenant::query()
            ->with([
                'principals' => fn ($query) => $query
                    ->select('id', 'tenant_id', 'name', 'email')
                    ->orderBy('name'),
            ])
            ->withCount(['users', 'principals', 'counselors', 'advisers', 'students'])
            ->search($search)
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Tenant $tenant): array => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'code' => $tenant->code,
                'school_id_code' => $tenant->school_id_code,
                'slug' => $tenant->slug,
                'address' => $tenant->address,
                'municipality' => $tenant->municipality,
                'district' => $tenant->district,
                'school_level' => $tenant->school_level->value,
                'school_level_label' => $tenant->school_level->label(),
                'contact_email' => $tenant->contact_email,
                'contact_phone' => $tenant->contact_phone,
                'is_active' => $tenant->is_active,
                'users_count' => (int) $tenant->users_count,
                'principals_count' => (int) $tenant->principals_count,
                'counselors_count' => (int) $tenant->counselors_count,
                'advisers_count' => (int) $tenant->advisers_count,
                'students_count' => (int) $tenant->students_count,
                'principals' => $tenant->principals
                    ->map(fn (User $principal): array => [
                        'id' => $principal->id,
                        'name' => $principal->name,
                        'email' => $principal->email,
                    ])
                    ->values()
                    ->all(),
                'created_at' => $tenant->created_at?->toISOString(),
            ]);

        return Inertia::render('tenants/Index', [
            'tenants' => $tenants,
            'filters' => [
                'search' => $search,
                'status' => in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all',
            ],
            'stats' => [
                'total' => Tenant::query()->count(),
                'active' => Tenant::query()->active()->count(),
                'principals' => User::query()
                    ->whereNotNull('tenant_id')
                    ->withRoleFilter(UserRole::Principal->value)
                    ->count(),
                'students' => User::query()
                    ->whereNotNull('tenant_id')
                    ->withRoleFilter(UserRole::Student->value)
                    ->count(),
            ],
            'schoolLevelOptions' => SchoolLevel::options(),
        ]);
    }

    /**
     * Store a newly created school campus tenant.
     */
    public function store(StoreTenantRequest $request): RedirectResponse
    {
        $tenant = Tenant::query()->create($request->validated());

        $this->auditLog->logCreated(
            model: $tenant,
            description: sprintf('Created school campus "%s" (%s).', $tenant->name, $tenant->code),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('School campus ":name" created.', ['name' => $tenant->name]),
        ]);

        return to_route('tenants.index');
    }

    /**
     * Update an existing school campus tenant.
     */
    public function update(UpdateTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $oldValues = $tenant->getAttributes();

        $tenant->update($request->validated());

        $this->auditLog->logUpdated(
            model: $tenant,
            oldValues: $oldValues,
            description: sprintf('Updated school campus "%s" (%s).', $tenant->name, $tenant->code),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('School campus ":name" updated.', ['name' => $tenant->name]),
        ]);

        return back();
    }

    /**
     * Remove a school campus tenant if it has no assigned users.
     */
    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        Gate::authorize('delete', $tenant);

        if ($tenant->users()->exists()) {
            throw ValidationException::withMessages([
                'tenant' => __('Cannot delete ":name" because users are still assigned to this campus. Reassign or remove its users first.', [
                    'name' => $tenant->name,
                ]),
            ]);
        }

        $deletedName = $tenant->name;
        $deletedCode = $tenant->code;
        $deletedId = $tenant->getKey();
        $oldValues = $tenant->getAttributes();

        $tenant->delete();

        $this->auditLog->logDeleted(
            model: $tenant,
            oldValues: $oldValues,
            description: sprintf('Deleted school campus "%s" (%s).', $deletedName, $deletedCode),
        );

        if ($request->hasSession() && (int) $request->session()->get(ResolveCurrentTenant::SESSION_KEY) === (int) $deletedId) {
            $request->session()->forget(ResolveCurrentTenant::SESSION_KEY);
            Tenant::forgetCurrent();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('School campus ":name" deleted.', ['name' => $deletedName]),
        ]);

        return back();
    }
}
