<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Checks Sanctum login, logout, current-user access, rate limits, and idle expiry from SRS and API > API reference > Auth.
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify login issues a token and both login and `GET /me` return the expected user payload.
     */
    public function test_login_and_me_return_user_role_department_and_permissions(): void
    {
        $department = Department::create(['name' => 'Design']);
        $user = User::factory()->create([
            'email' => 'rawan@example.com',
            'password' => 'secret',
            'role' => Role::Employee,
            'job_title' => 'Designer',
        ]);
        $user->department()->associate($department)->save();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'employee')
            ->assertJsonPath('data.user.department.id', $department->id)
            ->assertJsonPath('data.user.permissions', [
                'tasks.create', 'tasks.assign', 'tasks.update.own', 'stages.complete', 'team.view',
            ]);

        $token = $login->json('data.token');

        self::assertIsString($token);
        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.department.name', 'Design');

        self::assertSame('mobile', PersonalAccessToken::firstOrFail()->name);
    }

    /**
     * Verify wrong passwords and unknown emails return the same generic failure.
     */
    public function test_login_does_not_reveal_whether_an_email_exists(): void
    {
        User::factory()->create(['email' => 'known@example.com', 'password' => 'correct']);

        $wrongPassword = $this->postJson('/api/v1/auth/login', [
            'email' => 'known@example.com',
            'password' => 'wrong',
        ]);
        $unknownEmail = $this->postJson('/api/v1/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'wrong',
        ]);

        $wrongPassword->assertUnprocessable()->assertJsonPath('code', 'invalid_credentials');
        $unknownEmail->assertUnprocessable()->assertJsonPath('code', 'invalid_credentials');
        self::assertSame($wrongPassword->json(), $unknownEmail->json());
    }

    /**
     * Verify missing login fields use the standard validation envelope.
     */
    public function test_login_validates_required_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['errors' => ['email', 'password']]);
    }

    /**
     * Verify the sixth login attempt per email and IP is rate limited.
     */
    public function test_login_is_limited_to_five_attempts_per_email_and_ip(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'limit@example.com',
                'password' => 'wrong',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'limit@example.com',
            'password' => 'wrong',
        ])->assertTooManyRequests()->assertJsonPath('code', 'rate_limited');
    }

    /**
     * Verify logout deletes the current token and makes `GET /me` unauthenticated.
     */
    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $accessToken = $user->tokens()->firstOrFail();

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $accessToken->id]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    /**
     * Verify other API routes allow 60 requests per authenticated user per minute.
     */
    public function test_authenticated_api_routes_are_limited_per_user(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        }

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertTooManyRequests()
            ->assertJsonPath('code', 'rate_limited');
    }

    /**
     * Verify successful use refreshes the 30-day idle window and stale tokens are rejected.
     */
    public function test_tokens_expire_after_thirty_days_without_use(): void
    {
        $start = CarbonImmutable::parse('2026-12-14 12:00:00');
        $this->travelTo($start);
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $accessToken = PersonalAccessToken::firstOrFail();

        $this->travelTo($start->addDay());
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        self::assertTrue($accessToken->fresh()->last_used_at->equalTo($start->addDay()));

        $this->travelTo($start->addDays(32));
        self::assertFalse(AppServiceProvider::tokenIsActive($accessToken->fresh(), true));
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->travelBack();
    }
}
