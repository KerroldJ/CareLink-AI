<?php

namespace App\Http\Requests\Academics;

use App\Enums\UserRole;
use App\Models\Section;
use App\Models\User;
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
        $rawAdviserId = $this->input('adviser_id');

        $this->merge([
            'adviser_id' => is_numeric($rawAdviserId) ? (int) $rawAdviserId : null,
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
        $actor = $this->user();

        return [
            'adviser_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($actor): void {
                    if ($value === null) {
                        return;
                    }

                    $exists = User::query()
                        ->whereKey((int) $value)
                        ->where('tenant_id', $actor?->tenant_id)
                        ->withRoleFilter(UserRole::Adviser->value)
                        ->exists();

                    if (! $exists) {
                        $fail(__('The selected class adviser is invalid for this campus.'));
                    }
                },
            ],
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
