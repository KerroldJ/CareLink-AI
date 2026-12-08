<?php

namespace App\Enums;

enum CaseStatus: string
{
    case ScreenedOrReferred = 'screened_or_referred';
    case Scheduled = 'scheduled';
    case InitialConsultation = 'initial_consultation';
    case ActiveIntervention = 'active_intervention';
    case ExternalReferralOrFollowUp = 'external_referral_or_follow_up';
    case ResolvedClosed = 'resolved_closed';

    /**
     * Human-readable stage label matching the RA 12080 guidance lifecycle.
     */
    public function label(): string
    {
        return match ($this) {
            self::ScreenedOrReferred => 'Screened / Referred',
            self::Scheduled => 'Scheduled',
            self::InitialConsultation => 'Initial Consultation',
            self::ActiveIntervention => 'Active Intervention',
            self::ExternalReferralOrFollowUp => 'External Referral / Follow-Up',
            self::ResolvedClosed => 'Resolved / Closed',
        };
    }

    /**
     * Numeric step index (1-6) for lifecycle progress visualization.
     */
    public function stepOrder(): int
    {
        return match ($this) {
            self::ScreenedOrReferred => 1,
            self::Scheduled => 2,
            self::InitialConsultation => 3,
            self::ActiveIntervention => 4,
            self::ExternalReferralOrFollowUp => 5,
            self::ResolvedClosed => 6,
        };
    }

    /**
     * Whether the case is still open/active.
     */
    public function isOpen(): bool
    {
        return $this !== self::ResolvedClosed;
    }

    /**
     * All lifecycle values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * All open status values.
     *
     * @return list<string>
     */
    public static function openValues(): array
    {
        return array_values(array_map(
            static fn (self $status): string => $status->value,
            array_filter(self::cases(), static fn (self $status): bool => $status->isOpen()),
        ));
    }

    /**
     * Options for frontend lifecycle stepper and selectors.
     *
     * @return list<array{value: string, label: string, step: int}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'step' => $status->stepOrder(),
            ],
            self::cases(),
        );
    }
}
