<?php

namespace App\Enums;

enum CaseSource: string
{
    case Screening = 'screening';
    case SelfRequest = 'self_request';
    case AdviserReferral = 'adviser_referral';
    case PrincipalReferral = 'principal_referral';
    case CounselorIntake = 'counselor_intake';

    /**
     * Human-readable source label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Screening => 'Well-Being Screening',
            self::SelfRequest => 'Learner Self-Request',
            self::AdviserReferral => 'Class Adviser Referral',
            self::PrincipalReferral => 'Principal Referral',
            self::CounselorIntake => 'Guidance Associate Intake',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $source): string => $source->value, self::cases());
    }
}
