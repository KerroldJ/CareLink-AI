<?php

namespace App\Http\Requests\Tenants;

use App\Enums\SchoolLevel;
use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Tenant::class) ?? false;
    }

    /**
     * Normalize campus code, slug, and optional fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name', ''));
        $rawSlug = trim((string) $this->input('slug', ''));
        $rawCode = strtoupper(trim((string) $this->input('code', '')));
        $rawEmail = trim((string) $this->input('contact_email', ''));

        $this->merge([
            'name' => $name,
            'code' => $rawCode !== '' ? $rawCode : ($name !== '' ? Tenant::generateUniqueCode($name) : ''),
            'school_id_code' => trim((string) $this->input('school_id_code', '')) ?: null,
            'slug' => Str::slug($rawSlug !== '' ? $rawSlug : $name),
            'address' => trim((string) $this->input('address', '')) ?: null,
            'municipality' => trim((string) $this->input('municipality', '')) ?: null,
            'district' => trim((string) $this->input('district', '')) ?: null,
            'school_level' => trim((string) $this->input('school_level', '')) ?: SchoolLevel::Integrated->value,
            'contact_email' => $rawEmail !== '' ? strtolower($rawEmail) : null,
            'contact_phone' => trim((string) $this->input('contact_phone', '')) ?: null,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32', Rule::unique(Tenant::class, 'code')],
            'school_id_code' => ['nullable', 'string', 'max:32', Rule::unique(Tenant::class, 'school_id_code')],
            'slug' => ['required', 'string', 'max:255', Rule::unique(Tenant::class, 'slug')],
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
