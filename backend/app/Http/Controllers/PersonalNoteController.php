<?php

namespace App\Http\Controllers;

use App\GoldAnalysisUploads;
use App\Http\Requests\SavePersonalNoteRequest;
use App\Http\Resources\PersonalNoteResource;
use App\Models\PersonalNote;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PersonalNoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['view' => ['sometimes', 'in:notes,archive,trash']]);
        $view = $request->input('view', 'notes');
        $query = PersonalNote::query()->where('user_id', $request->user()->id)->with('images');
        if ($view === 'trash') {
            $query->onlyTrashed();
        } else {
            $query->where('archived', $view === 'archive');
        }

        return response()->json(['data' => PersonalNoteResource::collection($query->orderByDesc('pinned')->orderByDesc('updated_at')->orderByDesc('id')->get())->resolve($request)]);
    }

    public function show(Request $request, string $key): PersonalNoteResource
    {
        $this->validateKey($key);
        $attributes = ['user_id' => $request->user()->id, 'key' => $key];
        $note = PersonalNote::withTrashed()->where($attributes)->first();
        abort_if($note !== null && $note->trashed(), 404);

        return $this->respond($note ?? new PersonalNote($attributes));
    }

    public function update(SavePersonalNoteRequest $request, string $key): PersonalNoteResource
    {
        $this->validateKey($key);
        $createdPaths = [];
        try {
            $note = DB::transaction(function () use ($request, $key, &$createdPaths): PersonalNote {
                User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $attributes = ['user_id' => $request->user()->id, 'key' => $key];
                $note = PersonalNote::withTrashed()->where($attributes)->first() ?? new PersonalNote($attributes);
                abort_if($note->trashed(), 409, 'This note is in Trash. Restore it before editing.');
                $this->checkRevision($note, $request->integer('revision'));
                $defaults = ['title' => null, 'body' => null, 'color' => $note->color, 'pinned' => $note->pinned, 'archived' => $note->archived];
                $note->fill(array_replace($defaults, $request->safe()->only(PersonalNote::FIELDS)));
                $note->revision++;
                $note->save();
                GoldAnalysisUploads::store($note, $request->file('images', []), $request->user()->id, $createdPaths);

                return $note;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($createdPaths);
            throw $exception;
        }

        return $this->respond($note);
    }

    public function destroy(Request $request, string $key): PersonalNoteResource
    {
        return $this->changeTrash($request, $key, false);
    }

    public function restore(Request $request, string $key): PersonalNoteResource
    {
        return $this->changeTrash($request, $key, true);
    }

    private function changeTrash(Request $request, string $key, bool $restore): PersonalNoteResource
    {
        $this->validateKey($key);
        $request->validate(['revision' => ['required', 'integer', 'min:0']]);
        $note = DB::transaction(function () use ($request, $key, $restore): PersonalNote {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $note = PersonalNote::withTrashed()->where('user_id', $request->user()->id)->where('key', $key)->firstOrFail();
            $this->checkRevision($note, $request->integer('revision'));
            abort_if($restore !== $note->trashed(), 409, 'This note has already moved. Refresh your notes.');
            $note->revision++;
            if ($restore) {
                $note->restore();
            } else {
                $note->save();
                $note->delete();
            }

            return $note;
        });

        return $this->respond($note);
    }

    private function respond(PersonalNote $note): PersonalNoteResource
    {
        if ($note->exists) {
            $note->load('images');
        } else {
            $note->setRelation('images', collect());
        }

        return PersonalNoteResource::make($note);
    }

    private function checkRevision(PersonalNote $note, int $revision): void
    {
        if ($note->revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'This note changed in another window. Refresh your notes and reopen it before saving.']);
        }
    }

    private function validateKey(string $key): void
    {
        validator(['key' => $key], ['key' => ['required', 'uuid']])->validate();
    }
}
