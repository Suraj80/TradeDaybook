<?php

namespace Tests\Feature;

use App\Models\GoldPremarket;
use App\Models\GoldPremarketImage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoldPremarketImageTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_multiple_images_save_with_the_plan_and_restore_in_upload_order(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $response = $this->post('/api/gold-premarket/2026-12-15', [
            '_method' => 'PUT', 'decision' => 'Wait', 'plan_notes' => 'See the chart levels',
            'images' => [UploadedFile::fake()->image('dxy.png', 100, 100), UploadedFile::fake()->image('xauusd.png', 200, 100)],
        ], ['Accept' => 'application/json']);
        $response->assertCreated()->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.images.0.name', 'dxy.png')->assertJsonPath('data.images.1.name', 'xauusd.png')
            ->assertJsonPath('data.plan_notes', 'See the chart levels')->assertJsonMissingPath('data.images.0.path')
            ->assertJsonMissingPath('data.images.0.checksum');
        $this->getJson('/api/gold-premarket/2026-12-15')->assertOk()->assertJsonCount(2, 'data.images');
        $this->get($response->json('data.images.0.url'))->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        foreach (GoldPremarketImage::query()->get() as $image) {
            Storage::disk('local')->assertExists($image->path);
        }
        $this->assertDatabaseCount('gold_premarkets', 1);
        $this->assertDatabaseCount('gold_premarket_images', 2);
    }

    public function test_duplicate_upload_retries_do_not_create_duplicate_images(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $image = UploadedFile::fake()->image('chart.png', 100, 100);
        foreach ([1, 2] as $attempt) {
            $this->post('/api/gold-premarket/2026-12-15', [
                '_method' => 'PUT', 'images' => [$image],
            ], ['Accept' => 'application/json'])->assertSuccessful()->assertJsonCount(1, 'data.images');
        }
        $this->assertDatabaseCount('gold_premarket_images', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_editing_text_preserves_existing_images(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $this->post('/api/gold-premarket/2026-12-15', [
            '_method' => 'PUT', 'images' => [UploadedFile::fake()->image('chart.png')],
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->putJson('/api/gold-premarket/2026-12-15', ['plan_notes' => 'Updated notes'])
            ->assertOk()->assertJsonCount(1, 'data.images')->assertJsonPath('data.plan_notes', 'Updated notes');
    }

    public function test_other_owners_cannot_read_images_or_associate_them_with_their_plan(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $day = GoldPremarket::factory()->create(['user_id' => $owner, 'trading_date' => '2026-12-15']);
        $image = GoldPremarketImage::factory()->create(['gold_premarket_id' => $day]);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-premarket-images/'.$image->id)->assertNotFound();
        $this->getJson('/api/gold-premarket/2026-12-15')->assertJsonPath('data.images', []);
    }

    public function test_image_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/gold-premarket-images/1')->assertUnauthorized();
        $this->get('/api/gold-premarket-images/1')->assertUnauthorized();
    }

    public function test_invalid_or_oversized_images_do_not_change_the_saved_plan(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        GoldPremarket::factory()->create(['user_id' => $user, 'trading_date' => '2026-12-15', 'plan_notes' => 'Original notes']);
        $this->actingAs($user);
        foreach ([
            UploadedFile::fake()->create('chart.svg', 1, 'image/svg+xml'),
            UploadedFile::fake()->image('oversized.png')->size(2049),
        ] as $file) {
            $this->post('/api/gold-premarket/2026-12-15', [
                '_method' => 'PUT', 'plan_notes' => 'Must not overwrite', 'images' => [$file],
            ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('images.0');
        }
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $user->id, 'plan_notes' => 'Original notes']);
        $this->assertDatabaseCount('gold_premarket_images', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_total_upload_size_is_limited_before_any_save(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $files = [];
        foreach (range(1, 4) as $number) {
            $files[] = UploadedFile::fake()->image('chart-'.$number.'.png')->size(2048);
        }
        $this->post('/api/gold-premarket/2026-12-15', [
            '_method' => 'PUT', 'images' => $files,
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('images')
            ->assertJsonPath('errors.images.0', 'Selected images must total 7 MB or less per save.');
        $this->assertDatabaseCount('gold_premarkets', 0);
    }

    public function test_images_stay_with_their_selected_trading_date(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $this->post('/api/gold-premarket/2026-12-15', [
            '_method' => 'PUT', 'images' => [UploadedFile::fake()->image('chart.png')],
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->getJson('/api/gold-premarket/2026-12-16')->assertJsonPath('data.images', []);
    }
}
