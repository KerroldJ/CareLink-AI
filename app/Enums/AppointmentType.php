<?php

namespace App\Enums;

enum AppointmentType: string
{
    case Initial = 'initial';
    case FollowUp = 'follow_up';
    case Emergency = 'emergency';

    /**
     * Human-readable display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Initial Consultation',
            self::FollowUp => 'Follow-Up Session',
            self::Emergency => 'Urgent / Emergency Support',
        };
    }

    /**
     * All enum values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
