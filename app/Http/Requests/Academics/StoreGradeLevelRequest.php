<?php

namespace App\Http\Requests\Academics;

use App\Enums\SchoolLevel;
use App\Models\GradeLevel;
use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradeLevelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a grade level.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', GradeLevel::class) ?? false;
    }

    /**
     * Lock campus ownership to the acting user's campus and normalize inputs.
     */
    protected function prepareForValidation(): void
    {
        $actor = $this->user();
        $rawSortOrder = $this->input('sort_order');
        $campusLevel = $actor?->tenant?->school_level;
        $resolvedSchoolLevel = $campusLevel !== null && $campusLevel !== SchoolLevel::Integrated
            ? $campusLevel->value
            : (trim((string) $this->input('school_level', '')) ?: SchoolLevel::JuniorHigh->value);

        $this->merge([
            'tenant_id' => $actor?->tenant_id,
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
        $tenantId = $this->input('tenant_id');

        return [
            'tenant_id' => ['required', 'integer', Rule::exists(Tenant::class, 'id')],
            'name' => [
                'required',
                'string',
                'max:64',
                Rule::unique(GradeLevel::class, 'name')->where('tenant_id', $tenantId),
            ],
            'school_level' => ['required', 'string', Rule::in(SchoolLevel::gradeBandValues())],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }
}
