<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ResolveCurrentTenant;
use App\Http\Requests\Tenants\SwitchActiveTenantRequest;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ActiveTenantController extends Controller
{
    /**
     * Switch the administrator's active school campus context.
     */
    public function update(SwitchActiveTenantRequest $request): RedirectResponse
    {
        $tenantId = $request->validated('tenant_id');

        if ($tenantId === null) {
            $request->session()->forget(ResolveCurrentTenant::SESSION_KEY);
            Tenant::forgetCurrent();

            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('Switched view to All Campuses.'),
            ]);

            return back();
        }

        $tenant = Tenant::query()->findOrFail((int) $tenantId);

        $request->session()->put(ResolveCurrentTenant::SESSION_KEY, $tenant->getKey());
        $tenant->makeCurrent();

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => __('Switched active campus to :name.', ['name' => $tenant->name]),
        ]);

        return back();
    }
}
