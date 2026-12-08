<?php

namespace App\Enums;

enum ReferralDirection: string
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';

    public function label(): string
    {
        return match ($this) {
            self::Inbound => 'Inbound to Guidance',
            self::Outbound => 'Outbound External Referral',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $dir): string => $dir->value, self::cases());
    }
}
