<?php

namespace App\Http\Controllers;

use App\GoldAnalysisUploads;
use App\Http\Requests\SaveGoldPlaybookSetupRequest;
use App\Http\Resources\GoldPlaybookSetupResource;
use App\Models\GoldPlaybookSetup;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GoldPlaybookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $setups = GoldPlaybookSetup::query()->where('user_id', $request->user()->id)->with('images')->orderBy('name')->orderBy('id')->get();

        return response()->json(['data' => GoldPlaybookSetupResource::collection($setups)->resolve($request)]);
    }

    public function show(Request $request, string $key): GoldPlaybookSetupResource
    {
        $this->validateKey($key);
        $attributes = ['user_id' => $request->user()->id, 'key' => $key];
        $setup = GoldPlaybookSetup::withTrashed()->where($attributes)->first() ?? new GoldPlaybookSetup($attributes);
        abort_if($setup->trashed(), 404);

        return $this->respond($setup);
    }

    public function update(SaveGoldPlaybookSetupRequest $request, string $key): GoldPlaybookSetupResource
    {
        $this->validateKey($key);
        $createdPaths = [];
        try {
            $setup = DB::transaction(function () use ($request, $key, &$createdPaths): GoldPlaybookSetup {
                User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $attributes = ['user_id' => $request->user()->id, 'key' => $key];
                $setup = GoldPlaybookSetup::withTrashed()->where($attributes)->first() ?? new GoldPlaybookSetup($attributes);
                abort_if($setup->trashed(), 409, 'This setup was deleted. Return to the playbook before continuing.');
                if (($setup->revision ?? 0) !== $request->integer('revision')) {
                    throw ValidationException::withMessages(['revision' => 'This setup changed in another window. Reopen it from the playbook before saving.']);
                }
                $setup->fill(array_replace(array_fill_keys(GoldPlaybookSetup::FIELDS, null), $request->safe()->only(GoldPlaybookSetup::FIELDS)));
                $setup->revision = ($setup->revision ?? 0) + 1;
                $setup->save();
                GoldAnalysisUploads::store($setup, $request->file('images', []), $request->user()->id, $createdPaths);

                return $setup;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($createdPaths);
            throw $exception;
        }

        return $this->respond($setup);
    }

    public function destroy(Request $request, string $key): Response
    {
        $this->validateKey($key);
        $request->validate(['revision' => ['required', 'integer', 'min:0']]);
        DB::transaction(function () use ($request, $key): void {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $setup = GoldPlaybookSetup::query()->where('user_id', $request->user()->id)->where('key', $key)->firstOrFail();
            if ($setup->revision !== $request->integer('revision')) {
                throw ValidationException::withMessages(['revision' => 'This setup changed in another window. Reopen it before deleting.']);
            }
            $setup->revision++;
            $setup->save();
            $setup->delete();
        });

        return response()->noContent();
    }

    private function respond(GoldPlaybookSetup $setup): GoldPlaybookSetupResource
    {
        if ($setup->exists) {
            $setup->load('images');
        } else {
            $setup->setRelation('images', collect());
        }

        return GoldPlaybookSetupResource::make($setup);
    }

    private function validateKey(string $key): void
    {
        validator(['key' => $key], ['key' => ['required', 'uuid']])->validate();
    }
}
