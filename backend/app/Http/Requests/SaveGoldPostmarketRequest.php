<?php

namespace App\Http\Requests;

use App\GoldAnalysisUploads;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveGoldPostmarketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'activity' => ['nullable', Rule::in(['Traded', 'No trade'])],
            'no_trade_reason' => ['nullable', 'string', 'max:5000'],
            'net_pnl' => ['nullable', 'numeric', 'between:-9999999999.99,9999999999.99', 'decimal:0,2'],
            'adherence' => ['nullable', Rule::in(['Followed', 'Partially followed', 'Broke plan', 'No plan'])],
            'review_notes' => ['nullable', 'string', 'max:5000'],
            'next_improvement' => ['nullable', 'string', 'max:5000'],
            'rating' => ['nullable', 'integer', 'between:1,10'],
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
