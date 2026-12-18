<?php

namespace App\Services\Audit;

use App\Enums\AuditAction;
use App\Http\Controllers\ImpersonationController;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Attribute keys that must never be persisted to audit payloads.
     *
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Record a model creation event.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function logCreated(
        Model $model,
        ?string $description = null,
        array $metadata = [],
        ?User $actor = null,
        ?int $tenantId = null,
    ): AuditLog {
        return $this->log(
            action: AuditAction::Created,
            auditable: $model,
            oldValues: null,
            newValues: $this->extractAttributes($model),
            description: $description ?? sprintf('Created %s #%s', class_basename($model), (string) $model->getKey()),
            metadata: $metadata,
            actor: $actor,
            tenantId: $tenantId,
        );
    }

    /**
     * Record a model update event with only the changed before/after values.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>  $metadata
     */
    public function logUpdated(
        Model $model,
        array $oldValues,
        ?array $newValues = null,
        ?string $description = null,
        array $metadata = [],
        ?User $actor = null,
        ?int $tenantId = null,
    ): AuditLog {
        $before = $this->sanitizePayload($oldValues, $model);
        $after = $this->sanitizePayload($newValues ?? $model->getAttributes(), $model);

        $changedOld = [];
        $changedNew = [];

        $allKeys = array_unique(array_merge(array_keys($before), array_keys($after)));

        foreach ($allKeys as $key) {
            if ($key === 'updated_at') {
                continue;
            }

            $oldValue = $before[$key] ?? null;
            $newValue = $after[$key] ?? null;

            if ($oldValue !== $newValue) {
                $changedOld[$key] = $oldValue;
                $changedNew[$key] = $newValue;
            }
        }

        return $this->log(
            action: AuditAction::Updated,
            auditable: $model,
            oldValues: $changedOld !== [] ? $changedOld : null,
            newValues: $changedNew !== [] ? $changedNew : null,
            description: $description ?? sprintf('Updated %s #%s', class_basename($model), (string) $model->getKey()),
            metadata: $metadata,
            actor: $actor,
            tenantId: $tenantId,
        );
    }

    /**
     * Record a model deletion event.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>  $metadata
     */
    public function logDeleted(
        Model $model,
        ?array $oldValues = null,
        ?string $description = null,
        array $metadata = [],
        ?User $actor = null,
        ?int $tenantId = null,
    ): AuditLog {
        return $this->log(
            action: AuditAction::Deleted,
            auditable: $model,
            oldValues: $oldValues !== null
                ? $this->sanitizePayload($oldValues, $model)
                : $this->extractAttributes($model),
            newValues: null,
            description: $description ?? sprintf('Deleted %s #%s', class_basename($model), (string) $model->getKey()),
            metadata: $metadata,
            actor: $actor,
            tenantId: $tenantId,
        );
    }

    /**
     * Record a read/view event for sensitive records.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function logViewed(
        Model $model,
        ?string $description = null,
        array $metadata = [],
        ?User $actor = null,
        ?int $tenantId = null,
    ): AuditLog {
        return $this->log(
            action: AuditAction::Viewed,
            auditable: $model,
            oldValues: null,
            newValues: null,
            description: $description ?? sprintf('Viewed %s #%s', class_basename($model), (string) $model->getKey()),
            metadata: $metadata,
            actor: $actor,
            tenantId: $tenantId,
        );
    }

    /**
     * Persist an audit log entry in the dedicated audit schema.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        AuditAction|string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null,
        array $metadata = [],
        ?User $actor = null,
        ?int $tenantId = null,
    ): AuditLog {
        $resolvedActor = $actor ?? $this->resolveAuthenticatedUser();
        $request = $this->resolveRequest();
        $impersonatorId = $this->resolveImpersonatorId($request);
        $resolvedTenantId = $this->resolveTenantId($tenantId, $auditable, $resolvedActor);

        $actionValue = $action instanceof AuditAction ? $action->value : $action;

        return AuditLog::query()->create([
            'tenant_id' => $resolvedTenantId,
            'user_id' => $resolvedActor?->getKey(),
            'impersonator_id' => $impersonatorId,
            'action' => $actionValue,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable !== null ? (string) $auditable->getKey() : null,
            'description' => $description,
            'old_values' => $oldValues !== null ? $this->sanitizePayload($oldValues, $auditable) : null,
            'new_values' => $newValues !== null ? $this->sanitizePayload($newValues, $auditable) : null,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'url' => $request?->fullUrl(),
            'method' => $request?->method(),
        ]);
    }

    /**
     * Extract and sanitize attributes from an Eloquent model.
     *
     * @return array<string, mixed>
     */
    private function extractAttributes(Model $model): array
    {
        return $this->sanitizePayload($model->getAttributes(), $model);
    }

    /**
     * Remove sensitive and hidden attributes from an audit payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $payload, ?Model $model = null): array
    {
        $hiddenKeys = $model !== null ? $model->getHidden() : [];
        $blockedKeys = array_flip(array_merge(self::REDACTED_KEYS, $hiddenKeys));

        return array_diff_key($payload, $blockedKeys);
    }

    /**
     * Resolve the currently authenticated user, if any.
     */
    private function resolveAuthenticatedUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Resolve the active HTTP request when running in a web context.
     */
    private function resolveRequest(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = app('request');

        return $request instanceof Request ? $request : null;
    }

    /**
     * Resolve the impersonating administrator ID from the current session, if present.
     */
    private function resolveImpersonatorId(?Request $request): ?int
    {
        if ($request === null || ! $request->hasSession()) {
            return null;
        }

        $impersonatorId = $request->session()->get(ImpersonationController::SESSION_KEY);

        return is_numeric($impersonatorId) ? (int) $impersonatorId : null;
    }

    /**
     * Resolve the school campus tenant ID associated with the audited event.
     */
    private function resolveTenantId(?int $explicitTenantId, ?Model $auditable, ?User $actor): ?int
    {
        if ($explicitTenantId !== null) {
            return $explicitTenantId;
        }

        if ($auditable instanceof Tenant) {
            return (int) $auditable->getKey();
        }

        if ($auditable !== null && is_numeric($auditable->getAttribute('tenant_id'))) {
            return (int) $auditable->getAttribute('tenant_id');
        }

        $currentTenant = Tenant::current();

        if ($currentTenant !== null) {
            return (int) $currentTenant->getKey();
        }

        return $actor?->tenant_id !== null ? (int) $actor->tenant_id : null;
    }
}
