<?php

namespace App\Http\Requests\Appointments;

use App\Enums\AppointmentMode;
use App\Enums\AppointmentType;
use App\Models\GuidanceAppointment;
use App\Models\ScreeningSubmission;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    /**
     * Determine if the counselor is authorized to schedule a guidance appointment.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', GuidanceAppointment::class) ?? false;
    }

    /**
     * Normalize fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $rawSubmissionId = $this->input('screening_submission_id');
        $rawParentId = $this->input('parent_appointment_id');

        $this->merge([
            'screening_submission_id' => is_numeric($rawSubmissionId) ? (int) $rawSubmissionId : null,
            'parent_appointment_id' => is_numeric($rawParentId) ? (int) $rawParentId : null,
            'appointment_type' => trim((string) $this->input('appointment_type', '')) ?: AppointmentType::Initial->value,
            'mode' => trim((string) $this->input('mode', '')) ?: AppointmentMode::InPerson->value,
            'location' => trim((string) $this->input('location', '')) ?: 'School Guidance Office',
            'slot_rationale' => trim((string) $this->input('slot_rationale', '')) ?: null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $actor = $this->user();

        return [
            'learner_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')->where('tenant_id', $actor?->tenant_id),
            ],
            'screening_submission_id' => [
                'nullable',
                'integer',
                Rule::exists(ScreeningSubmission::class, 'id')->where('tenant_id', $actor?->tenant_id),
            ],
            'parent_appointment_id' => [
                'nullable',
                'integer',
                Rule::exists(GuidanceAppointment::class, 'id')->where('tenant_id', $actor?->tenant_id),
            ],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'appointment_type' => ['required', 'string', Rule::in(AppointmentType::values())],
            'mode' => ['required', 'string', Rule::in(AppointmentMode::values())],
            'location' => ['required', 'string', 'max:160'],
            'slot_rationale' => ['nullable', 'string', 'max:255'],
        ];
    }
}
