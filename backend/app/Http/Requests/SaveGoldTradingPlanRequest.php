<?php

namespace App\Http\Requests;

use App\GoldAnalysisUploads;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveGoldTradingPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'setups' => ['present', 'array', 'max:50'],
            'setups.*' => ['array:key,side,trigger,entry_price,stop_price,target_price,lots,expected_profit,notes,images'],
            'setups.*.key' => ['nullable', 'uuid', 'distinct'],
            'setups.*.side' => ['nullable', Rule::in(['Buy', 'Sell'])],
            'setups.*.trigger' => ['nullable', 'string', 'max:5000'],
            'setups.*.entry_price' => ['nullable', 'numeric', 'between:0,99999999', 'decimal:0,4'],
            'setups.*.stop_price' => ['nullable', 'numeric', 'between:0,99999999', 'decimal:0,4'],
            'setups.*.target_price' => ['nullable', 'numeric', 'between:0,99999999', 'decimal:0,4'],
            'setups.*.lots' => ['nullable', 'integer', 'between:1,100000'],
            'setups.*.expected_profit' => ['nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'setups.*.notes' => ['nullable', 'string', 'max:5000'],
            ...GoldAnalysisUploads::rules('setups.*.images'),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            GoldAnalysisUploads::validateTotal($validator, $this->allFiles());
        }];
    }
}
