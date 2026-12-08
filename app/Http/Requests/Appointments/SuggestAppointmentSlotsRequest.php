<?php

namespace App\Http\Requests\Appointments;

use App\Enums\PriorityLevel;
use App\Models\GuidanceAppointment;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuggestAppointmentSlotsRequest extends FormRequest
{
    /**
     * Determine if the counselor is authorized to request conflict-free slot suggestions.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', GuidanceAppointment::class) ?? false;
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
            'priority_level' => ['nullable', 'string', Rule::in(PriorityLevel::values())],
            'duration_minutes' => ['nullable', 'integer', 'in:30,45,60'],
            'allow_core_override' => ['nullable', 'boolean'],
        ];
    }
}
