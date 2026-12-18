<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    /**
     * Determine whether the user can view audit logs.
     */
    public function viewAny(User $user): bool
    {
        if (! $user->can('audit_logs.view')) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->canManageCampusAcademics() && $user->tenant_id !== null;
    }

    /**
     * Determine whether the user can inspect a specific audit log entry.
     */
    public function view(User $user, AuditLog $auditLog): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $auditLog->tenant_id === $user->tenant_id;
    }
}
