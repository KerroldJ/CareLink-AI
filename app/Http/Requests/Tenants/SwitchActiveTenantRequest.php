<?php

namespace App\Http\Requests\Tenants;

use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SwitchActiveTenantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to switch active campus context.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Normalize empty tenant_id strings to null (All Campuses).
     */
    protected function prepareForValidation(): void
    {
        $tenantId = $this->input('tenant_id');

        if ($tenantId === '' || $tenantId === 'all') {
            $this->merge(['tenant_id' => null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['nullable', 'integer', Rule::exists(Tenant::class, 'id')],
        ];
    }
}
