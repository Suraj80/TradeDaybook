<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_registration_creates_a_user_and_authenticates_the_spa(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Daybook User',
            'email' => 'trader@example.com',
            'password' => 'long-password-123',
            'password_confirmation' => 'long-password-123',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPaths([
                'data.name' => 'Daybook User',
                'data.email' => 'trader@example.com',
            ])
            ->assertJsonMissingPath('data.password');

        $user = User::query()->where('email', 'trader@example.com')->firstOrFail();

        $this->assertModelExists($user);
        $this->assertTrue(Hash::check('long-password-123', $user->getRawOriginal('password')));

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_registration_rejects_invalid_email_and_short_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Daybook User',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertJsonValidationErrors(['email', 'password']);
        $this->assertSame(0, User::query()->count());
    }

    public function test_login_authenticates_a_user_and_returns_the_current_user(): void
    {
        $user = User::factory()->create([
            'email' => 'trader@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'TRADER@example.com',
            'password' => 'correct-password',
            'remember' => true,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', 'trader@example.com');
    }

    public function test_login_rejects_incorrect_credentials(): void
    {
        User::factory()->create([
            'email' => 'trader@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'trader@example.com',
            'password' => 'incorrect-password',
        ]);

        $response->assertJsonValidationErrors('email');
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Daybook User',
            'email' => 'trader@example.com',
            'password' => 'long-password-123',
            'password_confirmation' => 'long-password-123',
        ])->assertCreated();

        $this->postJson('/api/logout')->assertNoContent();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_user_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
