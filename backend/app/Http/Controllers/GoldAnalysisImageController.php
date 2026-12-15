<?php

namespace App\Http\Controllers;

use App\Models\GoldAnalysisImage;
use App\Models\GoldJournalTrade;
use App\Models\GoldPlaybookSetup;
use App\Models\GoldPostmarket;
use App\Models\GoldTradingPlan;
use App\Models\GoldTradingSetup;
use App\Models\PersonalNote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GoldAnalysisImageController extends Controller
{
    public function show(Request $request, string $image): BinaryFileResponse
    {
        $owner = $request->user()->id;
        $record = GoldAnalysisImage::query()->where(function (Builder $query) use ($owner): void {
            $query->whereIn('gold_trading_setup_id', GoldTradingSetup::query()->whereIn('gold_trading_plan_id',
                GoldTradingPlan::query()->where('user_id', $owner)->select('id'))->select('id'))
                ->orWhereIn('gold_postmarket_id', GoldPostmarket::query()->where('user_id', $owner)->select('id'))
                ->orWhereIn('gold_journal_trade_id', GoldJournalTrade::query()->where('user_id', $owner)->select('id'))
                ->orWhereIn('gold_playbook_setup_id', GoldPlaybookSetup::withTrashed()->where('user_id', $owner)->select('id'))
                ->orWhereIn('personal_note_id', PersonalNote::withTrashed()->where('user_id', $owner)->select('id'));
        })->findOrFail($image);
        abort_unless(Storage::disk('local')->exists($record->path), 404);

        return response()->file(Storage::disk('local')->path($record->path), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
    }
}
