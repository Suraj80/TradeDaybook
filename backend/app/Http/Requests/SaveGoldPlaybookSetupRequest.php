<?php

namespace App\Http\Requests;

use App\GoldAnalysisUploads;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveGoldPlaybookSetupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'revision' => ['required', 'integer', 'min:0'],
            'name' => ['required', 'string', 'max:120'],
            'entry_rules' => ['nullable', 'string', 'max:5000'],
            'invalidation' => ['nullable', 'string', 'max:5000'],
            'exit_plan' => ['nullable', 'string', 'max:5000'],
            ...GoldAnalysisUploads::rules('images'),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            GoldAnalysisUploads::validateTotal($validator, $this->allFiles());
        }];
    }
}
