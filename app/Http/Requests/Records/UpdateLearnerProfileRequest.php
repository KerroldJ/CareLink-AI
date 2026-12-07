<?php

namespace App\Http\Requests\Records;

use App\Models\LearnerProfile;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLearnerProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update the learner's non-clinical profile.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var User|null $learner */
        $learner = $this->route('learner');

        if (
            $actor === null
            || $learner === null
            || ! ($actor->isPrincipal() || $actor->isCounselor())
            || ! $actor->can('records.manage')
        ) {
            return false;
        }

        if ($actor->tenant_id === null || ! $learner->isStudent() || $learner->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        return true;
    }

    /**
     * Normalize optional profile inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'lrn' => trim((string) $this->input('lrn', '')) ?: null,
            'birthdate' => trim((string) $this->input('birthdate', '')) ?: null,
            'sex' => trim((string) $this->input('sex', '')) ?: null,
            'guardian_name' => trim((string) $this->input('guardian_name', '')) ?: null,
            'guardian_relationship' => trim((string) $this->input('guardian_relationship', '')) ?: null,
            'guardian_phone' => trim((string) $this->input('guardian_phone', '')) ?: null,
            'home_address' => trim((string) $this->input('home_address', '')) ?: null,
            'emergency_contact_notes' => trim((string) $this->input('emergency_contact_notes', '')) ?: null,
            'has_parental_consent' => $this->boolean('has_parental_consent'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $learner */
        $learner = $this->route('learner');
        $existingProfileId = $learner->learnerProfile?->getKey();

        return [
            'lrn' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique(LearnerProfile::class, 'lrn')->ignore($existingProfileId),
            ],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'sex' => ['nullable', 'string', Rule::in(['female', 'male', 'prefer_not_to_say'])],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_relationship' => ['nullable', 'string', 'max:64'],
            'guardian_phone' => ['nullable', 'string', 'max:50'],
            'home_address' => ['nullable', 'string', 'max:255'],
            'emergency_contact_notes' => ['nullable', 'string', 'max:1000'],
            'has_parental_consent' => ['required', 'boolean'],
        ];
    }
}
