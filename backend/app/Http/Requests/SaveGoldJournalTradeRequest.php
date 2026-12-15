<?php

namespace App\Http\Requests;

use App\GoldAnalysisUploads;
use App\Models\GoldJournalTrade;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveGoldJournalTradeRequest extends FormRequest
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
            'contract' => ['required', 'string', 'max:100'],
            'side' => ['required', 'in:Buy,Sell'],
            'trade_type' => ['sometimes', 'nullable', 'in:Intraday,Swing'],
            'entry_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'exit_at' => ['nullable', 'required_with:exit_price', 'date_format:Y-m-d\TH:i', 'after_or_equal:entry_at'],
            'entry_price' => ['required', 'numeric', 'gt:0', 'max:9999999999.9999', 'decimal:0,4'],
            'exit_price' => ['nullable', 'required_with:exit_at', 'numeric', 'gt:0', 'max:9999999999.9999', 'decimal:0,4'],
            'actual_stop' => ['nullable', 'numeric', 'min:0', 'max:9999999999.9999', 'decimal:0,4'],
            'lots' => ['required', 'integer', 'min:1', 'max:100000'],
            'charges' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'net_pnl' => ['nullable', 'numeric', 'between:-9999999999.99,9999999999.99', 'decimal:0,2'],
            'session' => ['nullable', 'in:Morning,Europe open,US open'],
            'adherence' => ['nullable', 'in:Followed,Partially followed,Broke plan,No plan'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'setup_key' => ['nullable', 'uuid'],
            'playbook_key' => ['sometimes', 'nullable', 'uuid'],
            ...GoldAnalysisUploads::rules('images'),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            GoldAnalysisUploads::validateTotal($validator, $this->allFiles());
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $entry = CarbonImmutable::parse($this->input('entry_at'), 'Asia/Kolkata');
            if ($entry->format('Y-m-d') !== $this->route('date')) {
                $validator->errors()->add('entry_at', 'Entry must fall on the selected IST trading date.');
            }
            if ($entry->format('H:i') < '09:00' || $entry->format('H:i') > '23:30') {
                $validator->errors()->add('entry_at', (GoldJournalTrade::selectedInstrument() === 'silver100' ? 'Silver100' : 'Gold Petal').' entry time must be between 9:00 am and 11:30 pm IST.');
            }
            if ($this->filled('exit_at') && CarbonImmutable::parse($this->input('exit_at'), 'Asia/Kolkata')->isAfter(CarbonImmutable::now())) {
                $validator->errors()->add('exit_at', 'Exit time cannot be later than the current date and time in IST.');
            }
            if ($this->filled('net_pnl') && ! $this->filled('exit_at')) {
                $validator->errors()->add('net_pnl', 'Close the trade before recording realized net P&L.');
            }
        }];
    }
}
