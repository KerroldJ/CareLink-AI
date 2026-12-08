<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\GuidanceAppointment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExcusePassController extends Controller
{
    /**
     * Display strictly non-confidential approved counseling excuse passes for Class Advisers and campus staff.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewExcuses', GuidanceAppointment::class);

        /** @var User $actor */
        $actor = $request->user();

        $query = GuidanceAppointment::query()
            ->where('tenant_id', $actor->tenant_id)
            ->whereIn('status', [
                AppointmentStatus::Scheduled->value,
                AppointmentStatus::Confirmed->value,
                AppointmentStatus::Completed->value,
            ])
            ->with(['learner:id,name,grade_level,section,section_id']);

        if ($actor->isAdviser()) {
            $sectionIds = $actor->advisorySections()->pluck('id')->all();
            $query->whereHas(
                'learner',
                fn ($q) => $sectionIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('section_id', $sectionIds),
            );
        } elseif ($actor->isStudent()) {
            $query->where('learner_id', $actor->getKey());
        }

        $passes = $query
            ->orderByDesc('starts_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (GuidanceAppointment $appointment): array => [
                'id' => $appointment->id,
                'excuse_pass_code' => $appointment->excuse_pass_code,
                'learner_name' => $appointment->learner->name,
                'grade_level' => $appointment->learner->grade_level,
                'section' => $appointment->learner->section,
                'date_display' => $appointment->starts_at->format('D, M j, Y'),
                'time_display' => $appointment->starts_at->format('g:i A').' – '.$appointment->ends_at->format('g:i A'),
                'status_label' => $appointment->status->label(),
                'notice' => 'Approved Guidance Office Appointment (Confidential details protected under RA 12080)',
            ]);

        return Inertia::render('adviser/Excuses', [
            'passes' => $passes,
            'isAdviserView' => $actor->isAdviser(),
        ]);
    }
}
