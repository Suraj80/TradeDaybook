<?php

namespace App\Http\Requests;

use App\GoldAnalysisUploads;
use App\Models\PersonalNote;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SavePersonalNoteRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
            'color' => ['sometimes', Rule::in(PersonalNote::COLORS)],
            'pinned' => ['sometimes', 'boolean'],
            'archived' => ['sometimes', 'boolean'],
            ...GoldAnalysisUploads::rules('images'),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            GoldAnalysisUploads::validateTotal($validator, $this->allFiles());
            if ($validator->errors()->isNotEmpty() || $this->filled('title') || $this->filled('body') || count($this->file('images', [])) > 0) {
                return;
            }
            $hasImages = PersonalNote::query()->where('user_id', $this->user()->id)->where('key', $this->route('key'))->whereHas('images')->exists();
            if (! $hasImages) {
                $validator->errors()->add('title', 'Add a title, note text, or an image before saving.');
            }
        }];
    }
}
