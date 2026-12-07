<?php

namespace App\Http\Requests\Academics;

use App\Models\Section;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update the section.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var Section|null $section */
        $section = $this->route('section');

        if (
            $actor === null
            || $section === null
            || ! ($actor->isPrincipal() || $actor->isCounselor())
            || ! $actor->can('academics.update')
        ) {
            return false;
        }

        if ($actor->tenant_id === null || $section->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        return $actor->can('update', $section);
    }

    /**
     * Normalize input fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Section $section */
        $section = $this->route('section');

        return [
            'name' => [
                'required',
                'string',
                'max:64',
                Rule::unique(Section::class, 'name')
                    ->where('grade_level_id', $section->grade_level_id)
                    ->ignore($section->getKey()),
            ],
        ];
    }
}
