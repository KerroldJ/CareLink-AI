<?php

namespace App\Http\Requests\Academics;

use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\User;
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
        $rawAdviserId = $this->input('adviser_id');

        $this->merge([
            'grade_level_id' => is_numeric($rawGradeLevelId) ? (int) $rawGradeLevelId : null,
            'adviser_id' => is_numeric($rawAdviserId) ? (int) $rawAdviserId : null,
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

        $gradeLevelExists = Rule::exists(GradeLevel::class, 'id')
            ->where('tenant_id', $actor?->tenant_id);

        return [
            'grade_level_id' => ['required', 'integer', $gradeLevelExists],
            'adviser_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($actor): void {
                    if ($value === null) {
                        return;
                    }

                    $exists = User::query()
                        ->whereKey((int) $value)
                        ->where('tenant_id', $actor?->tenant_id)
                        ->withRoleFilter(UserRole::Adviser->value)
                        ->exists();

                    if (! $exists) {
                        $fail(__('The selected class adviser is invalid for this campus.'));
                    }
                },
            ],
            'name' => [
                'required',
                'string',
                'max:64',
                Rule::unique(Section::class, 'name')->where('grade_level_id', $gradeLevelId),
            ],
        ];
    }
}
