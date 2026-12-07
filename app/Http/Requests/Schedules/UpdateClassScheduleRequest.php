<?php

namespace App\Http\Requests\Schedules;

use App\Models\ClassSchedule;
use App\Models\Section;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update the class schedule block.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var ClassSchedule|null $schedule */
        $schedule = $this->route('class_schedule');

        if (
            $actor === null
            || $schedule === null
            || ! ($actor->isPrincipal() || $actor->isCounselor())
            || ! $actor->can('schedules.manage')
        ) {
            return false;
        }

        if ($actor->tenant_id === null || $schedule->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        return $actor->can('update', $schedule);
    }

    /**
     * Normalize schedule fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $rawSectionId = $this->input('section_id');
        $rawDay = $this->input('day_of_week');

        $this->merge([
            'section_id' => is_numeric($rawSectionId) ? (int) $rawSectionId : null,
            'day_of_week' => is_numeric($rawDay) ? (int) $rawDay : null,
            'start_time' => trim((string) $this->input('start_time', '')),
            'end_time' => trim((string) $this->input('end_time', '')),
            'subject_name' => trim((string) $this->input('subject_name', '')),
            'teacher_name' => trim((string) $this->input('teacher_name', '')) ?: null,
            'is_core_subject' => $this->boolean('is_core_subject'),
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
            'section_id' => [
                'required',
                'integer',
                Rule::exists(Section::class, 'id')->where('tenant_id', $actor?->tenant_id),
            ],
            'day_of_week' => ['required', 'integer', 'between:1,5'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'subject_name' => ['required', 'string', 'max:120'],
            'teacher_name' => ['nullable', 'string', 'max:120'],
            'is_core_subject' => ['required', 'boolean'],
        ];
    }
}
