<?php

namespace App\Http\Requests;

use App\Models\GoldPremarket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveGoldPremarketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'xauusd_direction' => ['nullable', Rule::in(['Up', 'Down', 'Sideways'])],
            'xagusd_direction' => ['nullable', Rule::in(['Up', 'Down', 'Sideways'])],
            'dxy_direction' => ['nullable', Rule::in(['Up', 'Down', 'Sideways'])],
            'treasury_direction' => ['nullable', Rule::in(['Up', 'Down', 'Sideways'])],
            'bias' => ['nullable', Rule::in(['Bullish', 'Bearish', 'Neutral'])],
            'support_price' => ['nullable', 'numeric', 'between:0,99999999', 'decimal:0,4'],
            'resistance_price' => ['nullable', 'numeric', 'between:0,99999999', 'decimal:0,4'],
            'decision' => ['nullable', Rule::in(['Trade', 'Wait', 'Skip'])],
            'plan_notes' => ['nullable', 'string', 'max:5000'],
            'max_daily_loss' => ['nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'max_lots' => ['nullable', 'integer', 'between:1,100000'],
            'events_notes' => ['nullable', 'string', 'max:5000'],
            'images' => ['sometimes', 'array', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'xauusd_direction' => 'XAUUSD direction',
            'xagusd_direction' => 'XAGUSD direction',
            'dxy_direction' => 'DXY direction',
            'treasury_direction' => 'US 10-year Treasury yield direction',
            'support_price' => 'support',
            'resistance_price' => 'resistance',
            'max_daily_loss' => 'maximum daily loss',
            'max_lots' => 'maximum lots',
            'plan_notes' => 'plan notes',
            'events_notes' => 'events / notes',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $bytes = collect($this->file('images', []))->sum(fn (UploadedFile $image): int => $image->getSize());
            if ($bytes > 7 * 1024 * 1024) {
                $validator->errors()->add('images', 'Selected images must total 7 MB or less per save.');
            }
            if (GoldPremarket::selectedInstrument() === 'silver100' && $this->filled('xauusd_direction')) {
                $validator->errors()->add('xauusd_direction', 'XAUUSD belongs to Gold Petal analysis.');
            }
            if (GoldPremarket::selectedInstrument() === 'gold_petal' && $this->filled('xagusd_direction')) {
                $validator->errors()->add('xagusd_direction', 'XAGUSD belongs to Silver100 analysis.');
            }
        }];
    }
}
