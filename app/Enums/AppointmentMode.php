<?php

namespace App\Enums;

enum AppointmentMode: string
{
    case InPerson = 'in_person';
    case Online = 'online';

    /**
     * Human-readable display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::InPerson => 'In-Person (Guidance Office)',
            self::Online => 'Online Consultation',
        };
    }

    /**
     * All enum values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $mode): string => $mode->value, self::cases());
    }
}
