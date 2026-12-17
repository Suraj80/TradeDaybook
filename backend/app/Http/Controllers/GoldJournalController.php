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
    public function history(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'instrument' => ['nullable', 'in:all,gold_petal,silver100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'trade_type' => ['nullable', 'in:Intraday,Swing'],
            'session' => ['nullable', 'in:Morning,Europe open,US open,Unspecified'],
            'adherence' => ['nullable', 'in:Followed,Partially followed,Broke plan,Unplanned,Unrated'],
            'setup' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $owner = $request->user()->id;
        $query = GoldJournalTrade::withoutGlobalScope('instrument')->where('user_id', $owner);
        if (($filters['instrument'] ?? 'all') !== 'all') {
            $query->where('instrument', $filters['instrument']);
        }
        if (! empty($filters['from'])) {
            $query->where('trading_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->where('trading_date', '<=', $filters['to']);
        }
        if (! empty($filters['trade_type'])) {
            $query->where('trade_type', $filters['trade_type']);
        }
        if (! empty($filters['session'])) {
            if ($filters['session'] === 'Unspecified') {
                $query->whereNull('session');
            } else {
                $query->where('session', $filters['session']);
            }
        }
        if (! empty($filters['adherence'])) {
            $rating = $filters['adherence'];
            if ($rating === 'Unplanned') {
                $query->where(fn ($q) => $q->whereNull('setup_key')->orWhereNull('planned_setup')->orWhere('adherence', 'No plan'));
            } elseif ($rating === 'Unrated') {
                $query->whereNotNull('setup_key')->whereNotNull('planned_setup')->where(fn ($q) => $q->whereNull('adherence')->orWhereNotIn('adherence', ['Followed', 'Partially followed', 'Broke plan', 'No plan']));
            } else {
                $query->whereNotNull('setup_key')->whereNotNull('planned_setup')->where('adherence', $rating);
            }
        }
        if (! empty($filters['setup'])) {
            if ($filters['setup'] === 'unlinked') {
                $query->whereNull('setup_key')->whereNull('playbook_key');
            } elseif (str_starts_with($filters['setup'], 'playbook:')) {
                $query->where('playbook_key', substr($filters['setup'], 9));
            } elseif (str_starts_with($filters['setup'], 'plan:')) {
                $parts = explode(':', $filters['setup'], 3);
                if (count($parts) === 3) {
                    $query->where('trading_date', $parts[1])->where('setup_key', $parts[2])->whereNull('playbook_key');
                } else {
                    $query->whereRaw('1 = 0');
                }
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        if (! empty($filters['search'])) {
            $term = '%'.addcslashes($filters['search'], '%_\\').'%';
            $query->where(fn ($q) => $q->where('contract', 'like', $term)->orWhere('notes', 'like', $term));
        }

        $optionQuery = GoldJournalTrade::withoutGlobalScope('instrument')->where('user_id', $owner);
        if (($filters['instrument'] ?? 'all') !== 'all') {
            $optionQuery->where('instrument', $filters['instrument']);
        }
        $options = $optionQuery->get(['trading_date', 'setup_key', 'planned_setup', 'playbook_key', 'playbook_setup'])
            ->map(function (GoldJournalTrade $trade): array {
                if ($trade->playbook_key !== null) {
                    return ['id' => 'playbook:'.$trade->playbook_key, 'label' => $trade->playbook_setup['name'] ?? 'Playbook setup'];
                }
                if ($trade->setup_key !== null) {
                    return ['id' => 'plan:'.$trade->trading_date.':'.$trade->setup_key, 'label' => 'Daily setup · '.$trade->trading_date.' · '.($trade->planned_setup['trigger'] ?? $trade->planned_setup['side'] ?? 'Untitled')];
                }

                return ['id' => 'unlinked', 'label' => 'No setup linked'];
            })->unique('id')->sortBy('label')->values();
        $trades = $query->orderByDesc('trading_date')->orderByDesc('entry_at')->orderByDesc('id')->paginate(20);

        return response()->json(['data' => [
            'trades' => $trades->getCollection()->map(fn (GoldJournalTrade $trade): array => [
                'key' => $trade->key, 'trading_date' => $trade->trading_date, 'instrument' => $trade->instrument,
                'contract' => $trade->contract, 'side' => $trade->side, 'trade_type' => $trade->trade_type,
                'entry_at' => $trade->entry_at->setTimezone('Asia/Kolkata')->format('Y-m-d\TH:i'),
                'status' => $trade->exit_at === null ? 'Open' : 'Closed', 'net_pnl' => $trade->exit_at === null ? null : $trade->net_pnl,
                'session' => $trade->session ?? 'Unspecified',
                'adherence' => $trade->setup_key === null || $trade->planned_setup === null || $trade->adherence === 'No plan' ? 'Unplanned' : ($trade->adherence ?? 'Unrated'),
                'setup' => $trade->playbook_key !== null ? ($trade->playbook_setup['name'] ?? 'Playbook setup') : ($trade->setup_key !== null ? ($trade->planned_setup['trigger'] ?? 'Daily setup') : 'No setup linked'),
            ])->values(),
            'setup_options' => $options,
            'pagination' => ['page' => $trades->currentPage(), 'last_page' => $trades->lastPage(), 'total' => $trades->total()],
        ]]);
    }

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
