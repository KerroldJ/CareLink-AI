<?php

namespace App\Http\Requests\Academics;

use App\Models\GradeLevel;
use App\Models\Section;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a section.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Section::class) ?? false;
    }

    /**
     * Normalize input fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $rawGradeLevelId = $this->input('grade_level_id');

        $this->merge([
            'grade_level_id' => is_numeric($rawGradeLevelId) ? (int) $rawGradeLevelId : null,
            'name' => trim((string) $this->input('name', '')),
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

        $gradeLevelExists = Rule::exists(GradeLevel::class, 'id');

        if ($actor !== null && ! $actor->isAdmin()) {
            $gradeLevelExists->where('tenant_id', $actor->tenant_id);
        }

        return [
            'grade_level_id' => ['required', 'integer', $gradeLevelExists],
            'name' => [
                'required',
                'string',
                'max:64',
                Rule::unique(Section::class, 'name')->where('grade_level_id', $gradeLevelId),
            ],
        ];
    }
}
