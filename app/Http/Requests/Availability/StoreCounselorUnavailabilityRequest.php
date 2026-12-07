<?php

namespace App\Http\Requests\Availability;

use App\Models\CounselorUnavailability;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCounselorUnavailabilityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a blackout period.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', CounselorUnavailability::class) ?? false;
    }

    /**
     * Normalize fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => trim((string) $this->input('reason', '')) ?: null,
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
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:160'],
        ];
    }
}
