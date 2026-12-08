<?php

namespace App\Http\Requests\Screenings;

use App\Models\ScreeningInstrument;
use App\Models\ScreeningSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScreeningSubmissionRequest extends FormRequest
{
    /**
     * Determine if the learner is authorized to submit a well-being check-in.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', ScreeningSubmission::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'screening_instrument_id' => [
                'required',
                'integer',
                Rule::exists(ScreeningInstrument::class, 'id')->where('is_active', true),
            ],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['required', 'integer', 'min:0', 'max:5'],
            'learner_reflection' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
