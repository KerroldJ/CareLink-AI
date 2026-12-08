<?php

namespace App\Http\Controllers;

use App\Enums\PriorityLevel;
use App\Enums\SchoolLevel;
use App\Http\Requests\Screenings\StoreScreeningSubmissionRequest;
use App\Models\ScreeningInstrument;
use App\Models\ScreeningQuestion;
use App\Models\ScreeningSubmission;
use App\Models\User;
use App\Services\Screening\WellBeingTriageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ScreeningController extends Controller
{
    public function __construct(
        private readonly WellBeingTriageService $triageService,
    ) {}

    /**
     * Display the learner's grade-appropriate confidential well-being check-in form.
     */
    public function checkIn(Request $request): Response
    {
        Gate::authorize('create', ScreeningSubmission::class);

        /** @var User $learner */
        $learner = $request->user();
        $learner->loadMissing('gradeLevelRecord:id,name,school_level');

        $targetLevel = $learner->gradeLevelRecord?->school_level ?? SchoolLevel::JuniorHigh;

        $instrument = ScreeningInstrument::query()
            ->where('is_active', true)
            ->where('school_level', $targetLevel->value)
            ->with('questions')
            ->latest('version')
            ->first()
            ?? ScreeningInstrument::query()
                ->where('is_active', true)
                ->with('questions')
                ->first();

        $pastCheckIns = ScreeningSubmission::query()
            ->where('tenant_id', $learner->tenant_id)
            ->where('learner_id', $learner->getKey())
            ->with('instrument:id,title')
            ->latest('submitted_at')
            ->limit(6)
            ->get()
            ->map(fn (ScreeningSubmission $submission): array => [
                'id' => $submission->id,
                'instrument_title' => $submission->instrument->title,
                'submitted_at_display' => $submission->submitted_at->format('M j, Y g:i A'),
                'reviewed' => $submission->reviewed_at !== null,
                'support_message' => $submission->priority_level === PriorityLevel::HighUrgent
                    ? 'A School Guidance Associate has been notified to reach out to you soon.'
                    : 'Thank you for checking in. Your School Guidance Office is here whenever you need support.',
            ])
            ->values()
            ->all();

        return Inertia::render('screenings/Take', [
            'instrument' => $instrument !== null
                ? [
                    'id' => $instrument->id,
                    'code' => $instrument->code,
                    'title' => $instrument->title,
                    'school_level' => $instrument->school_level->value,
                    'school_level_label' => $instrument->school_level->label(),
                    'description' => $instrument->description,
                    'questions' => $instrument->questions
                        ->map(fn (ScreeningQuestion $q): array => [
                            'id' => $q->id,
                            'domain' => $q->domain->value,
                            'domain_label' => $q->domain->label(),
                            'prompt' => $q->prompt,
                            'response_options' => $q->response_options,
                        ])
                        ->values()
                        ->all(),
                ]
                : null,
            'pastCheckIns' => $pastCheckIns,
        ]);
    }

    /**
     * Evaluate and store a learner's confidential well-being check-in.
     */
    public function store(StoreScreeningSubmissionRequest $request): RedirectResponse
    {
        /** @var User $learner */
        $learner = $request->user();
        $validated = $request->validated();

        $instrument = ScreeningInstrument::query()
            ->whereKey((int) $validated['screening_instrument_id'])
            ->where('is_active', true)
            ->with('questions')
            ->firstOrFail();

        /** @var array<int|string, int|string> $rawAnswers */
        $rawAnswers = $validated['answers'];
        $responses = [];

        foreach ($instrument->questions as $question) {
            $key = (string) $question->getKey();

            if (! array_key_exists($key, $rawAnswers) && ! array_key_exists($question->getKey(), $rawAnswers)) {
                throw ValidationException::withMessages([
                    'answers' => __('Please answer all check-in questions before submitting.'),
                ]);
            }

            $value = (int) ($rawAnswers[$key] ?? $rawAnswers[$question->getKey()]);
            $allowedValues = array_map('intval', array_column($question->response_options, 'value'));

            if (! in_array($value, $allowedValues, true)) {
                throw ValidationException::withMessages([
                    'answers' => __('One or more check-in answers are invalid.'),
                ]);
            }

            $responses[$question->getKey()] = $value;
        }

        $submission = $this->triageService->evaluateAndStore(
            learner: $learner,
            instrument: $instrument,
            responsesByQuestionId: $responses,
            learnerReflection: $validated['learner_reflection'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $submission->priority_level === PriorityLevel::HighUrgent
                ? __('Thank you for sharing. Your School Guidance Associate has been alerted to support you promptly.')
                : __('Thank you for completing your well-being check-in.'),
        ]);

        return back();
    }
}
