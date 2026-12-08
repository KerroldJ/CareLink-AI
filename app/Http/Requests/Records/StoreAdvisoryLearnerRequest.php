<?php

namespace App\Http\Requests\Records;

use App\Models\Section;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreAdvisoryLearnerRequest extends FormRequest
{
    /**
     * Determine if the acting class adviser is authorized to enroll a learner into one of their advisory sections.
     */
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null
            && $actor->isAdviser()
            && $actor->tenant_id !== null
            && $actor->can('records.view');
    }

    /**
     * Normalize learner enrollment inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $rawSectionId = $this->input('section_id');

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'student_id_number' => trim((string) $this->input('student_id_number', '')),
            'section_id' => is_numeric($rawSectionId) ? (int) $rawSectionId : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $actor */
        $actor = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'student_id_number' => [
                'required',
                'string',
                'max:64',
                Rule::unique(User::class, 'student_id_number')->where('tenant_id', $actor->tenant_id),
            ],
            'section_id' => [
                'required',
                'integer',
                Rule::exists(Section::class, 'id')
                    ->where('tenant_id', $actor->tenant_id)
                    ->where('adviser_id', $actor->getKey()),
            ],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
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
            'student_id_number' => 'student ID / LRN',
            'section_id' => 'advisory section',
        ];
    }
}
