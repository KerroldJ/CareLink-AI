<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveCurrentTenant
{
    public const SESSION_KEY = 'active_tenant_id';

    /**
     * Resolve and activate the current school campus tenant for the request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Tenant::forgetCurrent();

        $user = $request->user();

        if ($user !== null) {
            if ($user->tenant_id !== null) {
                $tenant = $user->tenant;

                if ($tenant !== null) {
                    $tenant->makeCurrent();
                }
            } elseif ($user->isAdmin() && $request->hasSession()) {
                $activeTenantId = $request->session()->get(self::SESSION_KEY);

                if (is_numeric($activeTenantId)) {
                    $tenant = Tenant::query()->find((int) $activeTenantId);

                    if ($tenant !== null) {
                        $tenant->makeCurrent();
                    } else {
                        $request->session()->forget(self::SESSION_KEY);
                    }
                }
            }
        }

        return $next($request);
    }
}
