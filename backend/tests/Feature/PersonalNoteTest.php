<?php

namespace Tests\Feature;

use App\Models\GoldAnalysisImage;
use App\Models\PersonalNote;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PersonalNoteTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_notes_require_authentication_and_reads_do_not_create_records(): void
    {
        $url = '/api/notes/'.Str::uuid();
        $this->getJson('/api/notes')->assertUnauthorized();
        $this->getJson($url)->assertUnauthorized();
        $this->putJson($url, ['revision' => 0, 'body' => 'Private'])->assertUnauthorized();
        $this->deleteJson($url, ['revision' => 0])->assertUnauthorized();
        $this->postJson($url.'/restore', ['revision' => 0])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/notes')->assertOk()->assertJsonPath('data', []);
        $this->getJson($url)->assertOk()->assertJsonPath('data.saved_at', null)->assertJsonPath('data.color', 'default');
        $this->assertDatabaseCount('personal_notes', 0);
    }

    public function test_notes_save_text_color_and_pin_without_duplicates_or_stale_overwrites(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $key = (string) Str::uuid();
        $url = '/api/notes/'.$key;
        $this->putJson($url, ['revision' => 0, 'body' => "A thought\nAnother line", 'color' => 'yellow', 'pinned' => true, 'user_id' => 999, 'deleted_at' => '2026-12-15'])->assertCreated()->assertJsonPath('data.body', "A thought\nAnother line")->assertJsonPath('data.pinned', true)->assertJsonPath('data.deleted_at', null);
        $this->putJson($url, ['revision' => 0, 'body' => 'Stale'])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->putJson($url, ['revision' => 1, 'title' => 'Idea', 'body' => '<script>alert("text only")</script>'])->assertOk()->assertJsonPath('data.revision', 2)->assertJsonPath('data.color', 'yellow')->assertJsonPath('data.pinned', true);
        $this->getJson($url)->assertOk()->assertJsonPath('data.title', 'Idea');
        $this->assertDatabaseHas('personal_notes', ['user_id' => $user->id, 'key' => $key, 'title' => 'Idea', 'color' => 'yellow', 'deleted_at' => null]);
        $this->assertDatabaseCount('personal_notes', 1);
    }

    public function test_pin_archive_and_trash_views_have_distinct_contents(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $pinned = PersonalNote::factory()->create(['user_id' => $user->id, 'pinned' => true]);
        $other = PersonalNote::factory()->create(['user_id' => $user->id, 'pinned' => false]);
        $archived = PersonalNote::factory()->create(['user_id' => $user->id, 'archived' => true]);
        $trashed = PersonalNote::factory()->create(['user_id' => $user->id]);
        $trashed->delete();
        $this->getJson('/api/notes')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.key', $pinned->key)->assertJsonPath('data.1.key', $other->key);
        $this->getJson('/api/notes?view=archive')->assertJsonCount(1, 'data')->assertJsonPath('data.0.key', $archived->key);
        $this->getJson('/api/notes?view=trash')->assertJsonCount(1, 'data')->assertJsonPath('data.0.key', $trashed->key);
        $this->putJson('/api/notes/'.$other->key, ['revision' => 1, 'title' => 'Archived now', 'archived' => true])->assertOk()->assertJsonPath('data.archived', true);
        $this->getJson('/api/notes?view=archive')->assertJsonCount(2, 'data');
    }

    public function test_trashing_is_reversible_and_cannot_be_overwritten_without_restoring(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $note = PersonalNote::factory()->create(['user_id' => $user->id, 'title' => 'Keep me', 'archived' => true, 'color' => 'purple', 'pinned' => true]);
        $url = '/api/notes/'.$note->key;
        $this->deleteJson($url, ['revision' => 1])->assertOk()->assertJsonPath('data.revision', 2);
        $this->assertSoftDeleted('personal_notes', ['key' => $note->key]);
        $this->getJson($url)->assertNotFound();
        $this->putJson($url, ['revision' => 2, 'title' => 'Overwrite trash'])->assertConflict();
        $this->postJson($url.'/restore', ['revision' => 1])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->postJson($url.'/restore', ['revision' => 2])->assertOk()->assertJsonPath('data.deleted_at', null)->assertJsonPath('data.revision', 3)->assertJsonPath('data.title', 'Keep me')->assertJsonPath('data.archived', true)->assertJsonPath('data.color', 'purple')->assertJsonPath('data.pinned', true);
        $this->assertDatabaseHas('personal_notes', ['key' => $note->key, 'deleted_at' => null, 'revision' => 3]);
        $this->deleteJson($url, ['revision' => 2])->assertUnprocessable()->assertJsonValidationErrors('revision');
    }

    public function test_other_owners_notes_are_private_in_every_view_and_write_action(): void
    {
        $foreign = PersonalNote::factory()->create(['title' => 'Private note']);
        $foreignArchive = PersonalNote::factory()->create(['archived' => true]);
        $foreignTrash = PersonalNote::factory()->create();
        $foreignTrash->delete();
        $this->actingAs(User::factory()->create());
        foreach (['notes', 'archive', 'trash'] as $view) {
            $this->getJson('/api/notes?view='.$view)->assertOk()->assertJsonPath('data', []);
        }
        $this->getJson('/api/notes/'.$foreign->key)->assertJsonPath('data.saved_at', null);
        $this->deleteJson('/api/notes/'.$foreign->key, ['revision' => 1])->assertNotFound();
        $this->postJson('/api/notes/'.$foreignTrash->key.'/restore', ['revision' => 1])->assertNotFound();
        $this->putJson('/api/notes/'.$foreign->key, ['revision' => 0, 'title' => 'My own note'])->assertCreated();
        $this->assertDatabaseHas('personal_notes', ['id' => $foreign->id, 'user_id' => $foreign->user_id, 'title' => 'Private note', 'deleted_at' => null]);
        $this->assertDatabaseHas('personal_notes', ['id' => $foreignArchive->id, 'archived' => true]);
        $this->assertSoftDeleted('personal_notes', ['id' => $foreignTrash->id]);
    }

    public function test_note_images_are_private_preserved_and_support_image_only_notes(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $url = '/api/notes/'.Str::uuid();
        $response = $this->post($url, ['_method' => 'PUT', 'revision' => 0, 'images' => [UploadedFile::fake()->image('one.png', 30, 30), UploadedFile::fake()->image('two.png', 40, 40)]], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.title', null)->assertJsonCount(2, 'data.images');
        $imageUrl = $response->json('data.images.0.url');
        foreach (GoldAnalysisImage::query()->get() as $image) {
            Storage::disk('local')->assertExists($image->path);
        }
        $this->getJson('/api/notes')->assertOk()->assertJsonCount(2, 'data.0.images');
        $this->putJson($url, ['revision' => 1, 'pinned' => true, 'archived' => true])->assertOk()->assertJsonCount(2, 'data.images');
        $this->post($url, ['_method' => 'PUT', 'revision' => 2, 'images' => [UploadedFile::fake()->image('one.png', 30, 30)]], ['Accept' => 'application/json'])->assertOk()->assertJsonCount(2, 'data.images');
        $this->deleteJson($url, ['revision' => 3])->assertOk()->assertJsonCount(2, 'data.images');
        $this->getJson('/api/notes?view=trash')->assertJsonCount(2, 'data.0.images');
        $this->get($imageUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson($url.'/restore', ['revision' => 4])->assertOk()->assertJsonCount(2, 'data.images');
        $this->getJson('/api/notes?view=archive')->assertJsonCount(2, 'data.0.images');
        $this->actingAs(User::factory()->create());
        $this->get($imageUrl)->assertNotFound();
        $this->assertDatabaseCount('gold_analysis_images', 2);
    }

    #[DataProvider('invalidImageUploads')]
    public function test_invalid_note_uploads_create_neither_notes_nor_files(string $kind, string $field): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $files = match ($kind) {
            'mime' => [UploadedFile::fake()->create('text.txt', 10, 'text/plain')],
            'size' => [UploadedFile::fake()->image('big.png')->size(2049)],
            'count' => array_map(fn (int $index): UploadedFile => UploadedFile::fake()->image($index.'.png'), range(1, 11)),
            'total' => array_map(fn (int $index): UploadedFile => UploadedFile::fake()->image($index.'.png')->size(800), range(1, 10)),
        };
        $this->post('/api/notes/'.Str::uuid(), ['_method' => 'PUT', 'revision' => 0, 'title' => 'Invalid upload', 'images' => $files], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('personal_notes', 0);
        $this->assertDatabaseCount('gold_analysis_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public static function invalidImageUploads(): array
    {
        return [['mime', 'images.0'], ['size', 'images.0'], ['count', 'images'], ['total', 'images']];
    }

    public function test_stale_note_image_upload_does_not_leak_files_or_replace_the_saved_note(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $note = PersonalNote::factory()->create(['user_id' => $user->id, 'title' => 'Original']);
        $this->post('/api/notes/'.$note->key, ['_method' => 'PUT', 'revision' => 0, 'title' => 'Stale edit', 'images' => [UploadedFile::fake()->image('stale.png')]], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertDatabaseHas('personal_notes', ['key' => $note->key, 'title' => 'Original', 'revision' => 1]);
        $this->assertDatabaseCount('gold_analysis_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    #[DataProvider('invalidNotes')]
    public function test_invalid_note_does_not_create_a_record(array $changes, string $field): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/notes/'.Str::uuid(), array_replace(['revision' => 0, 'title' => 'Valid title'], $changes))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('personal_notes', 0);
    }

    public static function invalidNotes(): array
    {
        return [
            [['title' => '  ', 'body' => null], 'title'], [['title' => str_repeat('a', 201)], 'title'],
            [['body' => str_repeat('a', 20001)], 'body'], [['color' => 'javascript:bad'], 'color'],
            [['pinned' => 'yes'], 'pinned'], [['archived' => 'yes'], 'archived'], [['revision' => -1], 'revision'],
        ];
    }

    public function test_title_only_and_body_only_notes_are_valid_and_invalid_views_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/notes/'.Str::uuid(), ['revision' => 0, 'title' => 'Title only'])->assertCreated();
        $this->putJson('/api/notes/'.Str::uuid(), ['revision' => 0, 'body' => 'Body only'])->assertCreated();
        $this->getJson('/api/notes?view=everyone')->assertUnprocessable()->assertJsonValidationErrors('view');
        $this->getJson('/api/notes/invalid-key')->assertUnprocessable()->assertJsonValidationErrors('key');
    }
}
