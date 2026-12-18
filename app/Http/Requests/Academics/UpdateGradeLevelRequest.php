<?php

namespace App\Http\Requests\Academics;

use App\Enums\SchoolLevel;
use App\Models\GradeLevel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradeLevelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update the grade level.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var GradeLevel|null $gradeLevel */
        $gradeLevel = $this->route('grade_level');

        if (
            $actor === null
            || $gradeLevel === null
            || ! $actor->canManageCampusAcademics()
            || ! $actor->can('academics.update')
        ) {
            return false;
        }

        if ($actor->tenant_id === null || $gradeLevel->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        return $actor->can('update', $gradeLevel);
    }

    /**
     * Normalize input fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $actor = $this->user();
        /** @var GradeLevel|null $gradeLevel */
        $gradeLevel = $this->route('grade_level');
        $rawSortOrder = $this->input('sort_order');
        $rawSchoolLevel = trim((string) $this->input('school_level', ''));
        $campusLevel = $actor?->tenant?->school_level;

        $resolvedSchoolLevel = $campusLevel !== null && $campusLevel !== SchoolLevel::Integrated
            ? $campusLevel->value
            : ($rawSchoolLevel !== ''
                ? $rawSchoolLevel
                : ($gradeLevel?->school_level->value ?? SchoolLevel::JuniorHigh->value));

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'school_level' => $resolvedSchoolLevel,
            'sort_order' => is_numeric($rawSortOrder) ? (int) $rawSortOrder : 0,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var GradeLevel $gradeLevel */
        $gradeLevel = $this->route('grade_level');

        return [
            'name' => [
                'required',
                'string',
                'max:64',
                Rule::unique(GradeLevel::class, 'name')
                    ->where('tenant_id', $gradeLevel->tenant_id)
                    ->ignore($gradeLevel->getKey()),
            ],
            'school_level' => ['required', 'string', Rule::in(SchoolLevel::gradeBandValues())],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }
}
