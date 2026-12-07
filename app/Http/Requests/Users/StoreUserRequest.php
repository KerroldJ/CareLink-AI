<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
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

        $tenantId = $rawTenantId === '' || $rawTenantId === null ? null : (int) $rawTenantId;

        if ($actor !== null && ! $actor->isAdmin()) {
            $tenantId = $actor->tenant_id;
        } elseif ($role === UserRole::Admin->value) {
            $tenantId = null;
        }

        $isStudent = $role === UserRole::Student->value;

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'role' => $role,
            'tenant_id' => $tenantId,
            'student_id_number' => $isStudent ? (trim((string) $this->input('student_id_number', '')) ?: null) : null,
            'grade_level' => $isStudent ? (trim((string) $this->input('grade_level', '')) ?: null) : null,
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
        $isAdmin = $actor?->isAdmin() ?? false;
        $roleEnum = UserRole::tryFrom((string) $this->input('role', ''));
        $requiresCampus = $roleEnum !== null && $roleEnum->isCampusScoped();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'role' => [
                'required',
                'string',
                Rule::in($isAdmin ? UserRole::values() : UserRole::principalManageableValues()),
            ],
            'tenant_id' => [
                Rule::requiredIf($requiresCampus),
                'nullable',
                'integer',
                Rule::exists(Tenant::class, 'id'),
            ],
            'student_id_number' => ['nullable', 'string', 'max:64'],
            'grade_level' => ['nullable', 'string', 'max:64'],
        ];
    }
}
