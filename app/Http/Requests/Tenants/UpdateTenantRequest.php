<?php

namespace App\Http\Requests\Tenants;

use App\Enums\SchoolLevel;
use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** @var Tenant|null $tenant */
        $tenant = $this->route('tenant');

        return $tenant !== null && ($this->user()?->can('update', $tenant) ?? false);
    }

    /**
     * Normalize campus code, slug, and optional fields before validation.
     */
    protected function prepareForValidation(): void
    {
        /** @var Tenant|null $tenant */
        $tenant = $this->route('tenant');
        $name = trim((string) $this->input('name', ''));
        $rawSlug = trim((string) $this->input('slug', ''));
        $rawCode = strtoupper(trim((string) $this->input('code', '')));
        $rawEmail = trim((string) $this->input('contact_email', ''));

        $this->merge([
            'name' => $name,
            'code' => $rawCode !== '' ? $rawCode : ($tenant instanceof Tenant ? $tenant->code : ''),
            'school_id_code' => trim((string) $this->input('school_id_code', '')) ?: null,
            'slug' => Str::slug($rawSlug !== '' ? $rawSlug : $name),
            'address' => trim((string) $this->input('address', '')) ?: null,
            'municipality' => trim((string) $this->input('municipality', '')) ?: null,
            'district' => trim((string) $this->input('district', '')) ?: null,
            'school_level' => trim((string) $this->input('school_level', '')) ?: SchoolLevel::Integrated->value,
            'contact_email' => $this->has('contact_email')
                ? ($rawEmail !== '' ? strtolower($rawEmail) : null)
                : ($tenant instanceof Tenant ? $tenant->contact_email : null),
            'contact_phone' => $this->has('contact_phone')
                ? (trim((string) $this->input('contact_phone', '')) ?: null)
                : ($tenant instanceof Tenant ? $tenant->contact_phone : null),
            'is_active' => $this->has('is_active')
                ? $this->boolean('is_active')
                : ($tenant instanceof Tenant ? $tenant->is_active : true),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Tenant $tenant */
        $tenant = $this->route('tenant');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32', Rule::unique(Tenant::class, 'code')->ignore($tenant->getKey())],
            'school_id_code' => ['nullable', 'string', 'max:32', Rule::unique(Tenant::class, 'school_id_code')->ignore($tenant->getKey())],
            'slug' => ['required', 'string', 'max:255', Rule::unique(Tenant::class, 'slug')->ignore($tenant->getKey())],
            'address' => ['nullable', 'string', 'max:255'],
            'municipality' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'school_level' => ['required', 'string', Rule::in(SchoolLevel::values())],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
