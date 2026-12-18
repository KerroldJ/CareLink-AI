<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ImpersonationController extends Controller
{
    public const SESSION_KEY = 'impersonator_id';

    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Begin impersonating the specified user account.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        if ($request->session()->has(self::SESSION_KEY)) {
            abort(403, 'You are already impersonating another account.');
        }

        Gate::authorize('impersonate', $user);

        /** @var User $impersonator */
        $impersonator = $request->user();

        $request->session()->put(self::SESSION_KEY, $impersonator->getKey());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $this->auditLog->log(
            action: AuditAction::ImpersonationStarted,
            auditable: $user,
            description: sprintf('Administrator "%s" started impersonating "%s".', $impersonator->name, $user->name),
            actor: $impersonator,
        );

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => __('Now impersonating :name.', ['name' => $user->name]),
        ]);

        return to_route('dashboard');
    }

    /**
     * Stop impersonating and restore the original administrator session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->get(self::SESSION_KEY);

        if (! is_numeric($impersonatorId)) {
            abort(403, 'No active impersonation session.');
        }

        $impersonator = User::query()->find((int) $impersonatorId);

        if ($impersonator === null || ! $impersonator->isAdmin()) {
            $request->session()->forget(self::SESSION_KEY);

            abort(403, 'Unable to restore the original administrator session.');
        }

        $impersonatedUser = $request->user();
        $impersonatedName = $impersonatedUser?->name;

        $request->session()->forget(self::SESSION_KEY);

        Auth::guard('web')->login($impersonator);
        $request->session()->regenerate();

        $this->auditLog->log(
            action: AuditAction::ImpersonationStopped,
            auditable: $impersonatedUser instanceof User ? $impersonatedUser : null,
            description: $impersonatedName !== null
                ? sprintf('Administrator "%s" stopped impersonating "%s".', $impersonator->name, $impersonatedName)
                : sprintf('Administrator "%s" stopped impersonating.', $impersonator->name),
            actor: $impersonator,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $impersonatedName !== null
                ? __('Stopped impersonating :name.', ['name' => $impersonatedName])
                : __('Returned to your administrator account.'),
        ]);

        return to_route('users.index');
    }
}
