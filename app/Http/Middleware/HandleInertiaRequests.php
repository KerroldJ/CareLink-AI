<?php

namespace App\Http\Middleware;

use App\Http\Controllers\ImpersonationController;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $isAdmin = false;

        if ($user !== null) {
            $user->loadMissing(['tenant:id,name,code,slug,is_active', 'roles:id,name']);
            $isAdmin = $user->isAdmin();
        }

        $currentTenant = Tenant::current();
        $impersonator = null;

        if ($user !== null && $request->hasSession()) {
            $impersonatorId = $request->session()->get(ImpersonationController::SESSION_KEY);

            if (is_numeric($impersonatorId)) {
                $impersonator = User::query()
                    ->select(['id', 'name', 'email'])
                    ->find((int) $impersonatorId);
            }
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'impersonation' => $impersonator !== null
                ? [
                    'isImpersonating' => true,
                    'impersonator' => [
                        'id' => $impersonator->id,
                        'name' => $impersonator->name,
                        'email' => $impersonator->email,
                    ],
                ]
                : [
                    'isImpersonating' => false,
                    'impersonator' => null,
                ],
            'auth' => [
                'user' => $user !== null
                    ? [
                        ...$user->toArray(),
                        'tenant' => $user->tenant !== null
                            ? [
                                'id' => $user->tenant->id,
                                'name' => $user->tenant->name,
                                'code' => $user->tenant->code,
                                'slug' => $user->tenant->slug,
                                'is_active' => $user->tenant->is_active,
                            ]
                            : null,
                        'roles' => $user->getRoleNames()->values()->all(),
                        'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                    ]
                    : null,
            ],
            'tenancy' => [
                'currentTenant' => $currentTenant !== null
                    ? [
                        'id' => $currentTenant->id,
                        'name' => $currentTenant->name,
                        'code' => $currentTenant->code,
                        'slug' => $currentTenant->slug,
                        'is_active' => $currentTenant->is_active,
                    ]
                    : null,
                'canSwitchTenant' => $isAdmin,
                'campuses' => $isAdmin
                    ? Tenant::query()
                        ->active()
                        ->orderBy('name')
                        ->get(['id', 'name', 'code'])
                        ->map(fn (Tenant $tenant): array => [
                            'id' => $tenant->id,
                            'name' => $tenant->name,
                            'code' => $tenant->code,
                        ])
                        ->all()
                    : [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'notifications' => $user !== null
                ? [
                    'unreadCount' => $user->unreadNotifications()->count(),
                    'items' => $user->notifications()
                        ->latest()
                        ->limit(6)
                        ->get()
                        ->map(fn (DatabaseNotification $notification): array => [
                            'id' => $notification->id,
                            'title' => (string) ($notification->data['title'] ?? 'Notification'),
                            'message' => (string) ($notification->data['message'] ?? ''),
                            'category' => (string) ($notification->data['category'] ?? 'general'),
                            'read_at' => $notification->read_at?->toIso8601String(),
                            'created_at_human' => $notification->created_at?->diffForHumans(),
                        ])
                        ->values()
                        ->all(),
                ]
                : [
                    'unreadCount' => 0,
                    'items' => [],
                ],
        ];
    }
}
