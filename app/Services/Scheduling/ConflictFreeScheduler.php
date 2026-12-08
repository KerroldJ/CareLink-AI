<?php

namespace App\Services\Scheduling;

use App\Enums\AppointmentMode;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\CaseStatus;
use App\Enums\PriorityLevel;
use App\Models\ClassSchedule;
use App\Models\CounselorAvailability;
use App\Models\CounselorUnavailability;
use App\Models\GuidanceAppointment;
use App\Models\GuidanceCase;
use App\Models\SchoolActivity;
use App\Models\User;
use App\Notifications\AdviserExcusePassNotification;
use App\Notifications\AppointmentAssignedNotification;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConflictFreeScheduler
{
    /**
     * Find top ranked conflict-free appointment slots by cross-referencing counselor availability,
     * counselor blackouts, existing appointments, school-wide activities, and the learner's timetable.
     *
     * @return list<array{
     *     starts_at: string,
     *     ends_at: string,
     *     starts_at_input: string,
     *     ends_at_input: string,
     *     display_label: string,
     *     day_label: string,
     *     time_range: string,
     *     conflict_score: int,
     *     rationale: string,
     *     overlaps_subject: string|null,
     *     is_core_override: bool
     * }>
     */
    public function suggestSlots(
        User $learner,
        User $counselor,
        PriorityLevel $priority = PriorityLevel::Moderate,
        int $durationMinutes = 45,
        ?CarbonInterface $from = null,
        int $limit = 3,
        bool $allowCoreOverride = false,
    ): array {
        $startCursor = $from !== null
            ? CarbonImmutable::instance($from)->seconds(0)
            : CarbonImmutable::now()->addMinutes(30)->seconds(0);

        $tenantId = $counselor->tenant_id;

        if ($tenantId === null || $learner->tenant_id !== $tenantId) {
            return [];
        }

        $availabilities = CounselorAvailability::query()
            ->where('tenant_id', $tenantId)
            ->where('counselor_id', $counselor->getKey())
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        if ($availabilities->isEmpty()) {
            return [];
        }

        $maxSearchDays = max(14, $priority->schedulingHorizonDays() + 7);
        $horizonEnd = $startCursor->addDays($maxSearchDays + 7)->endOfDay();

        $blackouts = CounselorUnavailability::query()
            ->where('tenant_id', $tenantId)
            ->where('counselor_id', $counselor->getKey())
            ->where('ends_at', '>=', $startCursor)
            ->where('starts_at', '<=', $horizonEnd)
            ->get();

        $existingAppointments = GuidanceAppointment::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', AppointmentStatus::activeBlockingValues())
            ->where('ends_at', '>=', $startCursor)
            ->where('starts_at', '<=', $horizonEnd)
            ->where(function ($query) use ($counselor, $learner): void {
                $query->where('counselor_id', $counselor->getKey())
                    ->orWhere('learner_id', $learner->getKey());
            })
            ->get();

        $blockingActivities = SchoolActivity::query()
            ->where('tenant_id', $tenantId)
            ->where('blocks_counseling', true)
            ->where('ends_at', '>=', $startCursor)
            ->where('starts_at', '<=', $horizonEnd)
            ->where(function ($query) use ($learner): void {
                $query->whereNull('grade_level_id')
                    ->orWhere('grade_level_id', $learner->grade_level_id);
            })
            ->where(function ($query) use ($learner): void {
                $query->whereNull('section_id')
                    ->orWhere('section_id', $learner->section_id);
            })
            ->get();

        /** @var Collection<int, Collection<int, ClassSchedule>> $timetableByDay */
        $timetableByDay = $learner->section_id !== null
            ? ClassSchedule::query()
                ->where('tenant_id', $tenantId)
                ->where('section_id', $learner->section_id)
                ->orderBy('start_time')
                ->get()
                ->groupBy('day_of_week')
            : collect();

        $targetSchoolDays = $priority->schedulingHorizonDays();
        $candidates = [];
        $schoolDaysVisited = 0;

        for ($dayOffset = 0; $dayOffset <= $maxSearchDays + 6 && $schoolDaysVisited < $maxSearchDays; $dayOffset++) {
            $dayDate = $startCursor->startOfDay()->addDays($dayOffset);
            $isoDay = (int) $dayDate->dayOfWeekIso;

            if ($isoDay > 5) {
                continue;
            }

            $schoolDaysVisited++;
            $withinPriorityHorizon = $schoolDaysVisited <= $targetSchoolDays;

            /** @var Collection<int, CounselorAvailability>|null $dayWindows */
            $dayWindows = $availabilities->get($isoDay);

            if ($dayWindows === null || $dayWindows->isEmpty()) {
                continue;
            }

            /** @var Collection<int, ClassSchedule> $dayClasses */
            $dayClasses = $timetableByDay->get($isoDay, collect());

            foreach ($dayWindows as $window) {
                $slotMinutes = $durationMinutes > 0 ? $durationMinutes : $window->slot_duration_minutes;
                [$startHour, $startMinute] = array_map('intval', explode(':', substr($window->start_time, 0, 5)));
                [$endHour, $endMinute] = array_map('intval', explode(':', substr($window->end_time, 0, 5)));

                $slotStart = $dayDate->setTime($startHour, $startMinute);
                $windowEnd = $dayDate->setTime($endHour, $endMinute);

                while ($slotStart->addMinutes($slotMinutes)->lessThanOrEqualTo($windowEnd)) {
                    $slotEnd = $slotStart->addMinutes($slotMinutes);

                    if ($slotStart->lessThan($startCursor)) {
                        $slotStart = $slotStart->addMinutes($slotMinutes);

                        continue;
                    }

                    if ($this->overlapsBlackout($slotStart, $slotEnd, $blackouts)) {
                        $slotStart = $slotStart->addMinutes($slotMinutes);

                        continue;
                    }

                    if ($this->overlapsAppointment($slotStart, $slotEnd, $existingAppointments)) {
                        $slotStart = $slotStart->addMinutes($slotMinutes);

                        continue;
                    }

                    if ($this->overlapsActivity($slotStart, $slotEnd, $blockingActivities)) {
                        $slotStart = $slotStart->addMinutes($slotMinutes);

                        continue;
                    }

                    $evaluation = $this->evaluateTimetableConflict(
                        slotStart: $slotStart,
                        slotEnd: $slotEnd,
                        dayClasses: $dayClasses,
                        priority: $priority,
                        allowCoreOverride: $allowCoreOverride,
                    );

                    if ($evaluation === null) {
                        $slotStart = $slotStart->addMinutes($slotMinutes);

                        continue;
                    }

                    $horizonPenalty = match (true) {
                        $withinPriorityHorizon => 0,
                        $priority === PriorityLevel::HighUrgent => 50,
                        $priority === PriorityLevel::Moderate => 30,
                        default => 15,
                    };
                    $rationale = $evaluation['rationale'].($withinPriorityHorizon ? '' : ' (next available window beyond SLA horizon)');

                    $candidates[] = [
                        'starts_at' => $slotStart->toIso8601String(),
                        'ends_at' => $slotEnd->toIso8601String(),
                        'starts_at_input' => $slotStart->format('Y-m-d\TH:i'),
                        'ends_at_input' => $slotEnd->format('Y-m-d\TH:i'),
                        'display_label' => $slotStart->format('D, M j · g:i A').'–'.$slotEnd->format('g:i A'),
                        'day_label' => $slotStart->format('l, M j, Y'),
                        'time_range' => $slotStart->format('g:i A').' – '.$slotEnd->format('g:i A'),
                        'conflict_score' => $evaluation['score'] + $horizonPenalty,
                        'rationale' => $rationale,
                        'overlaps_subject' => $evaluation['overlaps_subject'],
                        'is_core_override' => $evaluation['is_core_override'],
                        '_timestamp' => $slotStart->getTimestamp(),
                    ];

                    $slotStart = $slotStart->addMinutes($slotMinutes);
                }
            }

            if (count($candidates) >= $limit * 4 && $schoolDaysVisited >= $targetSchoolDays) {
                break;
            }
        }

        usort($candidates, static function (array $a, array $b): int {
            if ($a['conflict_score'] !== $b['conflict_score']) {
                return $a['conflict_score'] <=> $b['conflict_score'];
            }

            return $a['_timestamp'] <=> $b['_timestamp'];
        });

        return array_map(
            static function (array $item): array {
                unset($item['_timestamp']);

                return $item;
            },
            array_slice($candidates, 0, $limit),
        );
    }

    /**
     * Persist a scheduled guidance appointment and dispatch learner + non-confidential adviser notifications.
     */
    public function schedule(
        User $learner,
        User $counselor,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        AppointmentType $type = AppointmentType::Initial,
        AppointmentMode $mode = AppointmentMode::InPerson,
        string $location = 'School Guidance Office',
        ?string $slotRationale = null,
        ?int $screeningSubmissionId = null,
        ?int $parentAppointmentId = null,
        ?int $guidanceCaseId = null,
    ): GuidanceAppointment {
        return DB::transaction(function () use (
            $learner,
            $counselor,
            $startsAt,
            $endsAt,
            $type,
            $mode,
            $location,
            $slotRationale,
            $screeningSubmissionId,
            $parentAppointmentId,
            $guidanceCaseId,
        ): GuidanceAppointment {
            $openCase = $guidanceCaseId !== null
                ? GuidanceCase::query()
                    ->where('tenant_id', $counselor->tenant_id)
                    ->whereKey($guidanceCaseId)
                    ->first()
                : GuidanceCase::query()
                    ->where('tenant_id', $counselor->tenant_id)
                    ->where('learner_id', $learner->getKey())
                    ->whereIn('status', CaseStatus::openValues())
                    ->latest('opened_at')
                    ->first();

            $excuseCode = 'EXC-'.$startsAt->format('Ymd').'-'.strtoupper(Str::random(5));

            $appointment = GuidanceAppointment::query()->create([
                'tenant_id' => $counselor->tenant_id,
                'learner_id' => $learner->getKey(),
                'counselor_id' => $counselor->getKey(),
                'guidance_case_id' => $openCase?->getKey(),
                'screening_submission_id' => $screeningSubmissionId,
                'parent_appointment_id' => $parentAppointmentId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => AppointmentStatus::Scheduled->value,
                'appointment_type' => $type->value,
                'mode' => $mode->value,
                'location' => trim($location) !== '' ? trim($location) : 'School Guidance Office',
                'slot_rationale' => $slotRationale,
                'excuse_pass_code' => $excuseCode,
            ]);

            if ($openCase !== null && $openCase->status === CaseStatus::ScreenedOrReferred) {
                if ($openCase->counselor_id === null) {
                    $openCase->forceFill(['counselor_id' => $counselor->getKey()])->save();
                }
                $openCase->transitionTo(
                    CaseStatus::Scheduled,
                    $counselor,
                    "Appointment scheduled ({$excuseCode}).",
                );
            }

            $appointment->loadMissing(['learner.sectionRecord.adviser', 'learner.learnerProfile']);

            $learner->notify(new AppointmentAssignedNotification($appointment));

            $adviser = $appointment->learner->sectionRecord?->adviser;

            if ($adviser !== null && $adviser->tenant_id === $appointment->tenant_id) {
                $adviser->notify(new AdviserExcusePassNotification($appointment));
                $appointment->forceFill(['adviser_notified_at' => now()])->save();
            }

            return $appointment;
        });
    }

    /**
     * Evaluate overlap against the learner's section timetable for that weekday.
     *
     * @param  Collection<int, ClassSchedule>  $dayClasses
     * @return array{score: int, rationale: string, overlaps_subject: string|null, is_core_override: bool}|null
     */
    private function evaluateTimetableConflict(
        CarbonImmutable $slotStart,
        CarbonImmutable $slotEnd,
        Collection $dayClasses,
        PriorityLevel $priority,
        bool $allowCoreOverride,
    ): ?array {
        $overlappingCore = [];
        $overlappingNonCore = [];

        foreach ($dayClasses as $classBlock) {
            [$cStartH, $cStartM] = array_map('intval', explode(':', substr($classBlock->start_time, 0, 5)));
            [$cEndH, $cEndM] = array_map('intval', explode(':', substr($classBlock->end_time, 0, 5)));

            $classStart = $slotStart->setTime($cStartH, $cStartM);
            $classEnd = $slotStart->setTime($cEndH, $cEndM);

            if ($this->intervalsOverlap($slotStart, $slotEnd, $classStart, $classEnd)) {
                if ($classBlock->is_core_subject) {
                    $overlappingCore[] = $classBlock->subject_name;
                } else {
                    $overlappingNonCore[] = $classBlock->subject_name;
                }
            }
        }

        if ($overlappingCore !== []) {
            if (! ($allowCoreOverride && $priority === PriorityLevel::HighUrgent)) {
                return null;
            }

            $subjects = implode(', ', $overlappingCore);

            return [
                'score' => 80,
                'rationale' => "Urgent override: overlaps core subject ({$subjects}); counselor open slot",
                'overlaps_subject' => $subjects,
                'is_core_override' => true,
            ];
        }

        if ($overlappingNonCore !== []) {
            $subjects = implode(', ', $overlappingNonCore);

            return [
                'score' => 20,
                'rationale' => "Avoids core subjects & exams (overlaps flexible period: {$subjects})",
                'overlaps_subject' => $subjects,
                'is_core_override' => false,
            ];
        }

        return [
            'score' => 0,
            'rationale' => 'Vacant period — zero class or exam conflicts; matches counselor availability',
            'overlaps_subject' => null,
            'is_core_override' => false,
        ];
    }

    /**
     * @param  Collection<int, CounselorUnavailability>  $blackouts
     */
    private function overlapsBlackout(CarbonImmutable $start, CarbonImmutable $end, Collection $blackouts): bool
    {
        foreach ($blackouts as $block) {
            if ($this->intervalsOverlap($start, $end, $block->starts_at, $block->ends_at)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Collection<int, GuidanceAppointment>  $appointments
     */
    private function overlapsAppointment(CarbonImmutable $start, CarbonImmutable $end, Collection $appointments): bool
    {
        foreach ($appointments as $appointment) {
            if ($this->intervalsOverlap($start, $end, $appointment->starts_at, $appointment->ends_at)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Collection<int, SchoolActivity>  $activities
     */
    private function overlapsActivity(CarbonImmutable $start, CarbonImmutable $end, Collection $activities): bool
    {
        foreach ($activities as $activity) {
            if ($this->intervalsOverlap($start, $end, $activity->starts_at, $activity->ends_at)) {
                return true;
            }
        }

        return false;
    }

    private function intervalsOverlap(
        CarbonInterface $aStart,
        CarbonInterface $aEnd,
        CarbonInterface $bStart,
        CarbonInterface $bEnd,
    ): bool {
        return $aStart->lessThan($bEnd) && $aEnd->greaterThan($bStart);
    }
}
