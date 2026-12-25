<?php

namespace Tests\Feature\MobileApi;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class MobileAuthTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    private const DEVICE = ['device_name' => 'Pixel'];

    public function test_customer_logs_in_uses_token_and_logs_out(): void
    {
        $user = $this->userWithRole('user', ['last_seen_at' => null]);

        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', ...self::DEVICE])
            ->assertOk()->assertJsonPath('user.id', $user->id)->json('token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('email', $user->email);
        $this->assertNotNull($user->fresh()->last_seen_at);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_wrong_password_and_guests_are_rejected(): void
    {
        $user = $this->userWithRole('user');

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'sai', ...self::DEVICE])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->getJson('/api/v1/places?scope=following')->assertUnauthorized();
    }

    public function test_hotel_owner_and_blocked_customer_cannot_use_the_app(): void
    {
        $owner = $this->userWithRole('hotel_owner');
        $blocked = $this->userWithRole('user', ['status' => User::STATUS_BLOCKED]);

        foreach ([$owner, $blocked] as $user) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', ...self::DEVICE])
                ->assertUnprocessable()->assertJsonValidationErrors('email');
            $this->assertSame(0, $user->tokens()->count());
        }
    }

    public function test_blocking_a_customer_ends_the_running_session(): void
    {
        $user = $this->userWithRole('user');
        $token = $user->createToken('Pixel')->plainTextToken;
        $user->update(['status' => User::STATUS_BLOCKED]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_registration_always_creates_a_customer(): void
    {
        \App\Models\Role::findOrCreate('user', 'web');
        \App\Models\Role::findOrCreate('hotel_owner', 'web');

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Lan', 'email' => 'lan@example.com', 'password' => 'password', 'password_confirmation' => 'password',
            'role' => 'hotel_owner', ...self::DEVICE,
        ])->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'name']]);

        $user = User::where('email', 'lan@example.com')->sole();
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('hotel_owner'));
    }

    public function test_account_deletion_requires_the_password(): void
    {
        $user = $this->userWithRole('user');
        $token = $user->createToken('Pixel')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/me', ['password' => 'sai'])->assertUnprocessable();
        $this->assertModelExists($user);

        $this->withToken($token)->deleteJson('/api/v1/me', ['password' => 'password'])->assertNoContent();
        $this->assertModelMissing($user);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
