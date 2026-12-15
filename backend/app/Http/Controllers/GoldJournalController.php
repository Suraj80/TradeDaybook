<?php

namespace App\Http\Controllers;

use App\GoldAnalysisUploads;
use App\GoldJournalSummary;
use App\GoldRiskChecks;
use App\Http\Requests\SaveGoldJournalTradeRequest;
use App\Http\Resources\GoldJournalTradeResource;
use App\Http\Resources\GoldPlaybookSetupResource;
use App\Http\Resources\GoldTradingPlanResource;
use App\Models\GoldJournalTrade;
use App\Models\GoldPlaybookSetup;
use App\Models\GoldTradingPlan;
use App\Models\GoldTradingSetup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GoldJournalController extends Controller
{
    public function index(Request $request, string $date): JsonResponse
    {
        $this->validateRoute($date);
        $trades = GoldJournalTrade::query()->where('user_id', $request->user()->id)->where('trading_date', $date)->with('images')->orderBy('entry_at')->orderBy('id')->get();

        return response()->json(['data' => ['trading_date' => $date, 'trades' => GoldJournalTradeResource::collection($trades)->resolve($request), 'summary' => GoldJournalSummary::fromTrades($trades), 'risk' => GoldRiskChecks::forDay($request->user()->id, $date, $trades)]]);
    }

    public function show(Request $request, string $date, string $key): GoldJournalTradeResource
    {
        $this->validateRoute($date, $key);
        $attributes = ['user_id' => $request->user()->id, 'trading_date' => $date, 'key' => $key];
        $trade = GoldJournalTrade::withTrashed()->where($attributes)->first() ?? new GoldJournalTrade($attributes);
        abort_if($trade->trashed(), 404);

        return $this->respond($request, $trade);
    }

    public function update(SaveGoldJournalTradeRequest $request, string $date, string $key): GoldJournalTradeResource
    {
        $this->validateRoute($date, $key);
        $createdPaths = [];
        try {
            $trade = DB::transaction(function () use ($request, $date, $key, &$createdPaths): GoldJournalTrade {
                User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $attributes = ['user_id' => $request->user()->id, 'trading_date' => $date, 'key' => $key];
                $trade = GoldJournalTrade::withTrashed()->where($attributes)->first() ?? new GoldJournalTrade($attributes);
                abort_if($trade->trashed(), 409, 'This trade was deleted. Return to the Journal before continuing.');
                if (($trade->revision ?? 0) !== $request->integer('revision')) {
                    throw ValidationException::withMessages(['revision' => 'This trade changed in another window. Reopen it from the Journal before saving.']);
                }
                $values = array_replace(array_fill_keys(GoldJournalTrade::FIELDS, null), $request->safe()->only(GoldJournalTrade::FIELDS));
                if (! $request->has('trade_type')) {
                    $values['trade_type'] = $trade->trade_type;
                }
                if (! $request->has('playbook_key')) {
                    $values['playbook_key'] = $trade->playbook_key;
                }
                $entry = CarbonImmutable::parse($request->input('entry_at'), 'Asia/Kolkata')->utc();
                if ($values['setup_key'] !== $trade->setup_key || ! $trade->exists) {
                    $snapshot = null;
                    if ($values['setup_key'] !== null) {
                        $plan = GoldTradingPlan::query()->where('user_id', $request->user()->id)->where('trading_date', $date)->first();
                        $setup = $plan?->setups()->where('key', $values['setup_key'])->lockForUpdate()->first();
                        if ($setup === null) {
                            throw ValidationException::withMessages(['setup_key' => 'Choose a saved setup from this trading date or leave the trade unplanned.']);
                        }
                        $snapshot = ['key' => $setup->key, ...$setup->only(GoldTradingSetup::FIELDS), 'saved_at' => $setup->updated_at->toISOString(), 'captured_at' => now()->toISOString()];
                    }
                    $trade->planned_setup = $snapshot;
                }
                if ($values['playbook_key'] !== $trade->playbook_key || ! $trade->exists) {
                    $snapshot = null;
                    if ($values['playbook_key'] !== null) {
                        $setup = GoldPlaybookSetup::query()->where('user_id', $request->user()->id)->where('key', $values['playbook_key'])->lockForUpdate()->first();
                        if ($setup === null) {
                            throw ValidationException::withMessages(['playbook_key' => 'Choose a setup from your playbook or leave the playbook link empty.']);
                        }
                        $setup->load('images');
                        $snapshot = [...GoldPlaybookSetupResource::make($setup)->resolve($request), 'captured_at' => now()->toISOString()];
                    }
                    $trade->playbook_setup = $snapshot;
                }
                $trade->fill($values);
                $trade->entry_at = $entry;
                $trade->exit_at = $request->filled('exit_at') ? CarbonImmutable::parse($request->input('exit_at'), 'Asia/Kolkata')->utc() : null;
                $trade->revision = ($trade->revision ?? 0) + 1;
                $trade->save();
                GoldAnalysisUploads::store($trade, $request->file('images', []), $request->user()->id, $createdPaths);

                return $trade;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($createdPaths);
            throw $exception;
        }

        return $this->respond($request, $trade);
    }

    public function destroy(Request $request, string $date, string $key): Response
    {
        $this->validateRoute($date, $key);
        $request->validate(['revision' => ['required', 'integer', 'min:0']]);
        DB::transaction(function () use ($request, $date, $key): void {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $trade = GoldJournalTrade::query()->where('user_id', $request->user()->id)->where('trading_date', $date)->where('key', $key)->firstOrFail();
            if ($trade->revision !== $request->integer('revision')) {
                throw ValidationException::withMessages(['revision' => 'This trade changed in another window. Reopen it before deleting.']);
            }
            $trade->revision++;
            $trade->save();
            $trade->delete();
        });

        return response()->noContent();
    }

    private function respond(Request $request, GoldJournalTrade $trade): GoldJournalTradeResource
    {
        if ($trade->exists) {
            $trade->load('images');
        } else {
            $trade->setRelation('images', collect());
        }
        $plan = GoldTradingPlan::query()->where('user_id', $request->user()->id)->where('trading_date', $trade->trading_date)->with('setups.images')->first();

        $playbook = GoldPlaybookSetup::query()->where('user_id', $request->user()->id)->with('images')->orderBy('name')->orderBy('id')->get();

        return GoldJournalTradeResource::make($trade)->additional(['reference' => $plan === null ? null : GoldTradingPlanResource::make($plan)->resolve($request), 'risk' => GoldRiskChecks::forDay($request->user()->id, $trade->trading_date), 'playbook' => GoldPlaybookSetupResource::collection($playbook)->resolve($request)]);
    }

    private function validateRoute(string $date, ?string $key = null): void
    {
        validator(['trading_date' => $date, 'key' => $key], ['trading_date' => ['required', 'date_format:Y-m-d'], 'key' => ['nullable', 'uuid']])->validate();
    }
}
