<?php

namespace App\Http\Requests\Availability;

use App\Models\CounselorAvailability;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCounselorAvailabilityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a weekly availability window.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', CounselorAvailability::class) ?? false;
    }

    /**
     * Normalize fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $rawDay = $this->input('day_of_week');
        $rawDuration = $this->input('slot_duration_minutes');

        $this->merge([
            'day_of_week' => is_numeric($rawDay) ? (int) $rawDay : null,
            'start_time' => trim((string) $this->input('start_time', '')),
            'end_time' => trim((string) $this->input('end_time', '')),
            'slot_duration_minutes' => is_numeric($rawDuration) ? (int) $rawDuration : 45,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:1,5'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => ['required', 'integer', 'in:30,45,60'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
