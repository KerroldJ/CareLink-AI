<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a new user account.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * Enforce campus ownership and normalize inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $actor = $this->user();
        $role = trim((string) $this->input('role', ''));
        $rawTenantId = $this->input('tenant_id');
        $rawGradeLevelId = $this->input('grade_level_id');
        $rawSectionId = $this->input('section_id');

        $tenantId = is_numeric($rawTenantId) ? (int) $rawTenantId : null;

        if ($actor !== null && ! $actor->isAdmin()) {
            $tenantId = $actor->tenant_id;
        } elseif ($role === UserRole::Admin->value) {
            $tenantId = null;
        }

        $isStudent = $role === UserRole::Student->value;
        $roleEnum = UserRole::tryFrom($role);
        $isEmployee = $roleEnum !== null && $roleEnum->isEmployee();

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'role' => $role,
            'tenant_id' => $tenantId,
            'student_id_number' => $isStudent ? (trim((string) $this->input('student_id_number', '')) ?: null) : null,
            'grade_level_id' => $isStudent && is_numeric($rawGradeLevelId) ? (int) $rawGradeLevelId : null,
            'section_id' => $isStudent && is_numeric($rawSectionId) ? (int) $rawSectionId : null,
            'employee_id' => $isEmployee ? (trim((string) $this->input('employee_id', '')) ?: null) : null,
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
        $roleEnum = UserRole::tryFrom((string) $this->input('role', ''));
        $requiresCampus = $roleEnum !== null && $roleEnum->isCampusScoped();
        $isStudent = $roleEnum === UserRole::Student;
        $isEmployee = $roleEnum !== null && $roleEnum->isEmployee();
        $tenantId = $this->input('tenant_id');
        $gradeLevelId = $this->input('grade_level_id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'role' => [
                'required',
                'string',
                Rule::in(UserRole::manageableValuesBy($actor)),
            ],
            'tenant_id' => [
                Rule::requiredIf($requiresCampus),
                'nullable',
                'integer',
                Rule::exists(Tenant::class, 'id'),
            ],
            'student_id_number' => [
                Rule::requiredIf($isStudent),
                'nullable',
                'string',
                'max:64',
                Rule::unique(User::class, 'student_id_number')->where('tenant_id', $tenantId),
            ],
            'grade_level_id' => [
                Rule::requiredIf($isStudent),
                'nullable',
                'integer',
                Rule::exists(GradeLevel::class, 'id')->where('tenant_id', $tenantId),
            ],
            'section_id' => [
                Rule::requiredIf($isStudent),
                'nullable',
                'integer',
                Rule::exists(Section::class, 'id')
                    ->where('tenant_id', $tenantId)
                    ->where('grade_level_id', $gradeLevelId),
            ],
            'employee_id' => [
                Rule::requiredIf($isEmployee),
                'nullable',
                'string',
                'max:64',
                Rule::unique(User::class, 'employee_id')->where('tenant_id', $tenantId),
            ],
        ];
    }

    /**
     * Custom validation attribute labels.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tenant_id' => 'school campus',
            'grade_level_id' => 'grade',
            'section_id' => 'section',
            'student_id_number' => 'student ID',
            'employee_id' => 'employee ID',
        ];
    }
}
