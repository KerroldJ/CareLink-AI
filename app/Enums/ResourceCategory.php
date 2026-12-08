<?php

namespace App\Enums;

enum ResourceCategory: string
{
    case StressAnxiety = 'stress_anxiety';
    case StudySkills = 'study_skills';
    case EmotionalRegulation = 'emotional_regulation';
    case PeerRelationships = 'peer_relationships';
    case CrisisHotlines = 'crisis_hotlines';

    /**
     * Human-readable category label.
     */
    public function label(): string
    {
        return match ($this) {
            self::StressAnxiety => 'Stress & Anxiety Relief',
            self::StudySkills => 'Study & Exam Readiness',
            self::EmotionalRegulation => 'Emotional Well-Being',
            self::PeerRelationships => 'Peers & Belonging',
            self::CrisisHotlines => 'Immediate Help & Hotlines',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $category): string => $category->value, self::cases());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $category): array => [
                'value' => $category->value,
                'label' => $category->label(),
            ],
            self::cases(),
        );
    }
}
