<?php

namespace App\Models;

use App\Enums\AuditAction;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $user_id
 * @property int|null $impersonator_id
 * @property string $action
 * @property string|null $auditable_type
 * @property string|null $auditable_id
 * @property string|null $description
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property array<string, mixed>|null $metadata
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $url
 * @property string|null $method
 * @property Carbon|null $created_at
 */
#[Fillable([
    'tenant_id',
    'user_id',
    'impersonator_id',
    'action',
    'auditable_type',
    'auditable_id',
    'description',
    'old_values',
    'new_values',
    'metadata',
    'ip_address',
    'user_agent',
    'url',
    'method',
    'created_at',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public const SCHEMA = 'audit';

    public const TABLE = 'audit_logs';

    public const UPDATED_AT = null;

    /**
     * Resolve the schema-qualified table name for the given database driver.
     */
    public static function qualifiedTableName(string $driver): string
    {
        if ($driver === 'pgsql') {
            return self::SCHEMA.'.'.self::TABLE;
        }

        return self::TABLE;
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return self::qualifiedTableName($this->getConnection()->getDriverName());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The user who performed the audited action.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The original administrator if the action occurred during impersonation.
     *
     * @return BelongsTo<User, $this>
     */
    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }

    /**
     * The school campus tenant associated with the audited event.
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * The target Eloquent model affected by this audit entry.
     *
     * @return MorphTo<Model, $this>
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope query to audit logs for a specific Eloquent model instance.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForModel(Builder $query, Model $model): Builder
    {
        return $query
            ->where('auditable_type', $model->getMorphClass())
            ->where('auditable_id', (string) $model->getKey());
    }

    /**
     * Scope query to audit logs with a specific action.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithAction(Builder $query, AuditAction|string $action): Builder
    {
        $actionValue = $action instanceof AuditAction ? $action->value : $action;

        return $query->where('action', $actionValue);
    }

    /**
     * Scope query to audit logs performed by a specific user.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByActor(Builder $query, User|int $actor): Builder
    {
        $userId = $actor instanceof User ? $actor->getKey() : $actor;

        return $query->where('user_id', $userId);
    }
}
