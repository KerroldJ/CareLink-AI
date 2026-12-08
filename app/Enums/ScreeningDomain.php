<?php

namespace App\Enums;

enum ScreeningDomain: string
{
    case Emotional = 'emotional';
    case Academic = 'academic';
    case SocialPeer = 'social_peer';
    case Family = 'family';
    case SafetyCrisis = 'safety_crisis';

    /**
     * Human-readable domain label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Emotional => 'Emotional Well-Being',
            self::Academic => 'Academic Stress',
            self::SocialPeer => 'Peer & Social Belonging',
            self::Family => 'Home & Family Support',
            self::SafetyCrisis => 'Safety & Immediate Support',
        };
    }

    /**
     * All enum values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $domain): string => $domain->value, self::cases());
    }
}
