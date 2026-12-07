<?php

namespace App\Http\Requests\Schedules;

use App\Enums\SchoolActivityType;
use App\Models\GradeLevel;
use App\Models\SchoolActivity;
use App\Models\Section;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolActivityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update the school activity.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var SchoolActivity|null $activity */
        $activity = $this->route('school_activity');

        if (
            $actor === null
            || $activity === null
            || ! ($actor->isPrincipal() || $actor->isCounselor())
            || ! $actor->can('schedules.manage')
        ) {
            return false;
        }

        if ($actor->tenant_id === null || $activity->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        return $actor->can('update', $activity);
    }

    /**
     * Normalize school activity fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $rawGradeId = $this->input('grade_level_id');
        $rawSectionId = $this->input('section_id');

        $this->merge([
            'grade_level_id' => is_numeric($rawGradeId) ? (int) $rawGradeId : null,
            'section_id' => is_numeric($rawSectionId) ? (int) $rawSectionId : null,
            'title' => trim((string) $this->input('title', '')),
            'activity_type' => trim((string) $this->input('activity_type', '')),
            'description' => trim((string) $this->input('description', '')) ?: null,
            'blocks_counseling' => $this->boolean('blocks_counseling'),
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
        $gradeLevelId = $this->input('grade_level_id');

        $sectionRule = Rule::exists(Section::class, 'id')->where('tenant_id', $actor?->tenant_id);

        if ($gradeLevelId !== null) {
            $sectionRule->where('grade_level_id', $gradeLevelId);
        }

        return [
            'grade_level_id' => [
                'nullable',
                'integer',
                Rule::exists(GradeLevel::class, 'id')->where('tenant_id', $actor?->tenant_id),
            ],
            'section_id' => ['nullable', 'integer', $sectionRule],
            'title' => ['required', 'string', 'max:160'],
            'activity_type' => ['required', 'string', Rule::in(SchoolActivityType::values())],
            'description' => ['nullable', 'string', 'max:1000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'blocks_counseling' => ['required', 'boolean'],
        ];
    }
}
