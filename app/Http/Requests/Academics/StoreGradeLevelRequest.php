<?php

namespace App\Http\Requests\Academics;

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
     * Lock campus ownership for principals and normalize inputs.
     */
    protected function prepareForValidation(): void
    {
        $actor = $this->user();
        $rawTenantId = $this->input('tenant_id');
        $tenantId = $rawTenantId === '' || $rawTenantId === null ? null : (int) $rawTenantId;

        if ($actor !== null && ! $actor->isAdmin()) {
            $tenantId = $actor->tenant_id;
        }

        $rawSortOrder = $this->input('sort_order');

        $this->merge([
            'tenant_id' => $tenantId,
            'name' => trim((string) $this->input('name', '')),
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
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }
}
