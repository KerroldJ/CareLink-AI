<?php

namespace App\Enums;

enum SchoolActivityType: string
{
    case Exam = 'exam';
    case Assembly = 'assembly';
    case Holiday = 'holiday';
    case SchoolEvent = 'school_event';

    /**
     * Human-readable display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Exam => 'Examination',
            self::Assembly => 'School Assembly',
            self::Holiday => 'Holiday / No Classes',
            self::SchoolEvent => 'School Event',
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

    /**
     * Options array formatted for frontend select controls.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            self::cases(),
        );
    }
}
