<?php

namespace App\Enums;

enum AuditAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Viewed = 'viewed';
    case ImpersonationStarted = 'impersonation_started';
    case ImpersonationStopped = 'impersonation_stopped';

    /**
     * Human-readable label for the audit action.
     */
    public function label(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::Updated => 'Updated',
            self::Deleted => 'Deleted',
            self::Viewed => 'Viewed',
            self::ImpersonationStarted => 'Impersonation Started',
            self::ImpersonationStopped => 'Impersonation Stopped',
        };
    }
}
