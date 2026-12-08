<?php

namespace App\Http\Requests\Appointments;

use App\Enums\AppointmentStatus;
use App\Models\GuidanceAppointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentStatusRequest extends FormRequest
{
    /**
     * Determine if the counselor is authorized to update the appointment status.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var GuidanceAppointment|null $appointment */
        $appointment = $this->route('appointment');

        if ($actor === null || $appointment === null || ! $actor->isCounselor() || ! $actor->can('appointments.manage')) {
            return false;
        }

        if ($actor->tenant_id === null || $appointment->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        return $actor->can('update', $appointment);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(AppointmentStatus::values())],
        ];
    }
}
