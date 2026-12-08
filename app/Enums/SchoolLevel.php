<?php

namespace App\Enums;

enum SchoolLevel: string
{
    case Elementary = 'elementary';
    case JuniorHigh = 'junior_high';
    case SeniorHigh = 'senior_high';
    case College = 'college';
    case Integrated = 'integrated';

    /**
     * Human-readable display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Elementary => 'Elementary',
            self::JuniorHigh => 'Junior High School',
            self::SeniorHigh => 'Senior High School',
            self::College => 'College',
            self::Integrated => 'Integrated School',
        };
    }

    /**
     * Short display badge label.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Elementary => 'Elementary',
            self::JuniorHigh => 'JHS',
            self::SeniorHigh => 'SHS',
            self::College => 'College',
            self::Integrated => 'Integrated',
        };
    }

    /**
     * All school level values valid for campuses.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $level): string => $level->value, self::cases());
    }

    /**
     * Grade-level bands valid for individual grade levels and screenings.
     *
     * @return list<self>
     */
    public static function gradeBands(): array
    {
        return [
            self::Elementary,
            self::JuniorHigh,
            self::SeniorHigh,
            self::College,
        ];
    }

    /**
     * Grade-level band string values.
     *
     * @return list<string>
     */
    public static function gradeBandValues(): array
    {
        return array_map(static fn (self $level): string => $level->value, self::gradeBands());
    }

    /**
     * Options array formatted for frontend select controls.
     *
     * @param  list<self>|null  $levels
     * @return list<array{value: string, label: string, short_label: string}>
     */
    public static function options(?array $levels = null): array
    {
        $cases = $levels ?? self::cases();

        return array_map(
            static fn (self $level): array => [
                'value' => $level->value,
                'label' => $level->label(),
                'short_label' => $level->shortLabel(),
            ],
            $cases,
        );
    }
}
