<?php

namespace App\Enums;

enum PriorityLevel: string
{
    case Low = 'low';
    case Moderate = 'moderate';
    case HighUrgent = 'high_urgent';

    /**
     * Human-readable label for triage badges.
     */
    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low Priority',
            self::Moderate => 'Moderate Priority',
            self::HighUrgent => 'High / Urgent',
        };
    }

    /**
     * Numeric sort weight (higher = more urgent).
     */
    public function weight(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Moderate => 2,
            self::HighUrgent => 3,
        };
    }

    /**
     * Recommended guidance associate response SLA window.
     */
    public function recommendedWindow(): string
    {
        return match ($this) {
            self::Low => 'Routine check-in within 10 school days',
            self::Moderate => 'Guidance consultation within 3–5 school days',
            self::HighUrgent => 'Immediate outreach within 24–48 hours',
        };
    }

    /**
     * Maximum scheduling search horizon in school days.
     */
    public function schedulingHorizonDays(): int
    {
        return match ($this) {
            self::Low => 10,
            self::Moderate => 5,
            self::HighUrgent => 2,
        };
    }

    /**
     * All priority values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $level): string => $level->value, self::cases());
    }
}
