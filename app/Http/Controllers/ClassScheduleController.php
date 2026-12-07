<?php

namespace App\Http\Controllers;

use App\Enums\SchoolActivityType;
use App\Http\Requests\Schedules\StoreClassScheduleRequest;
use App\Http\Requests\Schedules\UpdateClassScheduleRequest;
use App\Models\ClassSchedule;
use App\Models\GradeLevel;
use App\Models\SchoolActivity;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClassScheduleController extends Controller
{
    /**
     * Display the campus academic timetables and school-wide activities manager.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ClassSchedule::class);

        /** @var User $actor */
        $actor = $request->user();

        $gradeLevels = GradeLevel::query()
            ->visibleTo($actor)
            ->with(['sections' => fn ($query) => $query->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (GradeLevel $grade): array => [
                'id' => $grade->id,
                'name' => $grade->name,
                'school_level_label' => $grade->school_level->shortLabel(),
                'sections' => $grade->sections
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'name' => $section->name,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        $allSectionIds = collect($gradeLevels)
            ->flatMap(fn (array $grade): array => array_column($grade['sections'], 'id'))
            ->values()
            ->all();

        $requestedSectionId = $request->integer('section_id');
        $selectedSectionId = in_array($requestedSectionId, $allSectionIds, true)
            ? $requestedSectionId
            : ($allSectionIds[0] ?? null);

        $schedules = $selectedSectionId !== null
            ? ClassSchedule::query()
                ->visibleTo($actor)
                ->where('section_id', $selectedSectionId)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(fn (ClassSchedule $schedule): array => [
                    'id' => $schedule->id,
                    'section_id' => $schedule->section_id,
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => substr($schedule->start_time, 0, 5),
                    'end_time' => substr($schedule->end_time, 0, 5),
                    'subject_name' => $schedule->subject_name,
                    'teacher_name' => $schedule->teacher_name,
                    'is_core_subject' => $schedule->is_core_subject,
                ])
                ->values()
                ->all()
            : [];

        $activities = SchoolActivity::query()
            ->visibleTo($actor)
            ->with(['gradeLevel:id,name', 'section:id,name'])
            ->orderBy('starts_at')
            ->get()
            ->map(fn (SchoolActivity $activity): array => [
                'id' => $activity->id,
                'grade_level_id' => $activity->grade_level_id,
                'grade_level_name' => $activity->gradeLevel?->name,
                'section_id' => $activity->section_id,
                'section_name' => $activity->section?->name,
                'title' => $activity->title,
                'activity_type' => $activity->activity_type->value,
                'activity_type_label' => $activity->activity_type->label(),
                'description' => $activity->description,
                'starts_at' => $activity->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $activity->ends_at->format('Y-m-d\TH:i'),
                'starts_at_display' => $activity->starts_at->format('M j, Y g:i A'),
                'ends_at_display' => $activity->ends_at->format('M j, Y g:i A'),
                'blocks_counseling' => $activity->blocks_counseling,
            ])
            ->values()
            ->all();

        $coreCount = ClassSchedule::query()->visibleTo($actor)->where('is_core_subject', true)->count();
        $totalBlocks = ClassSchedule::query()->visibleTo($actor)->count();
        $blockingActivities = SchoolActivity::query()
            ->visibleTo($actor)
            ->where('blocks_counseling', true)
            ->where('ends_at', '>=', now())
            ->count();

        return Inertia::render('academics/Schedules', [
            'gradeLevels' => $gradeLevels,
            'selectedSectionId' => $selectedSectionId !== null ? (string) $selectedSectionId : '',
            'schedules' => $schedules,
            'activities' => $activities,
            'activityTypeOptions' => SchoolActivityType::options(),
            'stats' => [
                'total_blocks' => $totalBlocks,
                'core_blocks' => $coreCount,
                'blocking_activities' => $blockingActivities,
            ],
        ]);
    }

    /**
     * Store a newly created class timetable block.
     */
    public function store(StoreClassScheduleRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $schedule = ClassSchedule::query()->create([
            ...$validated,
            'tenant_id' => $actor->tenant_id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Class period ":subject" added to timetable.', ['subject' => $schedule->subject_name]),
        ]);

        return back();
    }

    /**
     * Update an existing class timetable block.
     */
    public function update(UpdateClassScheduleRequest $request, ClassSchedule $classSchedule): RedirectResponse
    {
        $classSchedule->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Class period ":subject" updated.', ['subject' => $classSchedule->subject_name]),
        ]);

        return back();
    }

    /**
     * Remove a class timetable block.
     */
    public function destroy(Request $request, ClassSchedule $classSchedule): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! ($actor->isPrincipal() || $actor->isCounselor()) || ! $actor->can('schedules.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $classSchedule->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('delete', $classSchedule);

        $subject = $classSchedule->subject_name;
        $classSchedule->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Class period ":subject" removed.', ['subject' => $subject]),
        ]);

        return back();
    }
}
