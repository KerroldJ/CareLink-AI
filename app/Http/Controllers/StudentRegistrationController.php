<?php

namespace App\Http\Controllers;

use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentRegistrationController extends Controller
{
    /**
     * Resolve a single active school campus and its grade/section structure
     * from a Campus Enrollment Code without exposing other campuses.
     */
    public function lookupCampus(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->query('code', '')));

        if ($code === '') {
            return response()->json([
                'message' => __('Please enter your campus enrollment code.'),
            ], 422);
        }

        $campus = Tenant::query()
            ->active()
            ->where('allow_student_registration', true)
            ->whereRaw('UPPER(enrollment_code) = ?', [$code])
            ->first(['id', 'name', 'code', 'enrollment_code']);

        if ($campus === null) {
            return response()->json([
                'message' => __('Invalid enrollment code or student registration is currently paused for this campus.'),
            ], 404);
        }

        $gradeLevels = GradeLevel::query()
            ->where('tenant_id', $campus->getKey())
            ->with(['sections:id,grade_level_id,name'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'tenant_id', 'name', 'sort_order'])
            ->map(fn (GradeLevel $gradeLevel): array => [
                'id' => $gradeLevel->id,
                'tenant_id' => $gradeLevel->tenant_id,
                'name' => $gradeLevel->name,
                'sections' => $gradeLevel->sections
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'name' => $section->name,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        return response()->json([
            'campus' => [
                'id' => $campus->id,
                'name' => $campus->name,
                'code' => $campus->code,
                'enrollment_code' => $campus->enrollment_code,
            ],
            'gradeLevels' => $gradeLevels,
        ]);
    }

    /**
     * Display the pending approval holding page for self-registered learners.
     */
    public function pendingApproval(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->is_approved) {
            return to_route('dashboard');
        }

        $user->loadMissing('tenant:id,name,code');

        return Inertia::render('auth/PendingApproval', [
            'learner' => [
                'name' => $user->name,
                'email' => $user->email,
                'student_id_number' => $user->student_id_number,
                'grade_level' => $user->grade_level,
                'section' => $user->section,
                'campus_name' => $user->tenant?->name,
                'campus_code' => $user->tenant?->code,
            ],
        ]);
    }
}
