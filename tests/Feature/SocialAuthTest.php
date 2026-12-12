<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SocialAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Build clean in-memory SQLite schema matching production users & Sanctum tables
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 50);
            $table->string('password');
            $table->boolean('is_client')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tokenable_type');
            $table->string('tokenable_id', 36);
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['tokenable_type', 'tokenable_id']);
        });

        // Run our actual new migration against the in-memory schema
        $migration = require database_path('migrations/2026_12_10_120000_add_social_auth_columns_to_users_table.php');
        $migration->up();

        config()->set('services.google.client_ids', ['test-google-client-id.apps.googleusercontent.com']);
        config()->set('services.facebook.app_id', '1234567890');
        config()->set('services.facebook.app_secret', 'test-fb-secret');
        config()->set('services.facebook.graph_version', 'v19.0');

        // Ensure tests never touch any real ERP DB or external HTTP endpoints
        config()->set('database.connections.erp_db', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        Http::preventStrayRequests();
    }

    public function test_google_login_creates_verified_user_and_grants_bearer_access(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'sub' => 'google-uid-1001',
                'aud' => 'test-google-client-id.apps.googleusercontent.com',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) (time() + 3600),
                'email' => 'Rahim@Example.com',
                'email_verified' => 'true',
                'name' => 'Rahim Uddin',
                'picture' => 'https://lh3.googleusercontent.com/avatar.jpg',
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/social-login', [
            'provider' => 'google',
            'token' => 'mock-valid-google-id-token-12345',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'is_new_user' => true,
                'user' => [
                    'name' => 'Rahim Uddin',
                    'email' => 'rahim@example.com',
                    'avatar' => 'https://lh3.googleusercontent.com/avatar.jpg',
                    'provider' => 'google',
                    'is_client' => false,
                    'is_verified' => true,
                ],
            ]);

        $token = $response->json('token');
        $this->assertIsString($token);
        $this->assertStringContainsString('|', $token);

        $user = User::where('google_id', 'google-uid-1001')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->password);
        $this->assertNull($user->phone);
        $this->assertTrue($user->is_verified);

        // Verify returned Sanctum token grants access through VerifyCustomToken (auth.bearer)
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/guest-users')
            ->assertOk()
            ->assertJson(['success' => true]);

        // Verify logout revokes the issued Sanctum token cleanly
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/guest-users')
            ->assertStatus(401);

        // Second login with same Google user returns is_new_user = false without duplicates
        $second = $this->postJson('/api/auth/social-login', [
            'provider' => 'google',
            'token' => 'mock-valid-google-id-token-12345',
        ]);

        $second->assertOk()
            ->assertJson([
                'success' => true,
                'is_new_user' => false,
                'user' => ['id' => $user->id],
            ]);
        $this->assertSame(1, User::count());
    }

    public function test_google_login_rejects_mismatched_audience_or_unverified_email(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::sequence()
                ->push([
                    'sub' => 'google-uid-bad-aud',
                    'aud' => 'some-other-app-client-id',
                    'iss' => 'https://accounts.google.com',
                    'exp' => (string) (time() + 3600),
                    'email' => 'bad@example.com',
                    'email_verified' => 'true',
                ], 200)
                ->push([
                    'sub' => 'google-uid-unverified',
                    'aud' => 'test-google-client-id.apps.googleusercontent.com',
                    'iss' => 'https://accounts.google.com',
                    'exp' => (string) (time() + 3600),
                    'email' => 'unverified@example.com',
                    'email_verified' => 'false',
                ], 200),
        ]);

        $this->postJson('/api/auth/social-login', [
            'provider' => 'google',
            'token' => 'mock-google-token-wrong-aud',
        ])->assertStatus(401);

        $this->postJson('/api/auth/social-login', [
            'provider' => 'google',
            'token' => 'mock-google-token-unverified-email',
        ])->assertStatus(401);

        $this->assertSame(0, User::count());
    }

    public function test_facebook_login_links_existing_google_user_by_email_without_overwriting_google_id(): void
    {
        $existing = User::create([
            'name' => 'Karim Hasan',
            'email' => 'karim@example.com',
            'google_id' => 'google-uid-2002',
            'phone' => null,
            'password' => null,
            'is_client' => false,
            'is_verified' => true,
            'email_verified_at' => now(),
        ]);

        Http::fake([
            'https://graph.facebook.com/v19.0/debug_token*' => Http::response([
                'data' => [
                    'app_id' => '1234567890',
                    'is_valid' => true,
                    'user_id' => 'fb-uid-9001',
                    'expires_at' => time() + 3600,
                ],
            ], 200),
            'https://graph.facebook.com/v19.0/me*' => Http::response([
                'id' => 'fb-uid-9001',
                'name' => 'Karim Hasan',
                'email' => 'karim@example.com',
                'picture' => [
                    'data' => ['url' => 'https://graph.facebook.com/fb-avatar.jpg'],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/social-login', [
            'provider' => 'facebook',
            'token' => 'mock-valid-facebook-access-token',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'is_new_user' => false,
                'user' => [
                    'id' => $existing->id,
                    'email' => 'karim@example.com',
                    'provider' => 'facebook',
                ],
            ]);

        $existing->refresh();
        $this->assertSame('google-uid-2002', $existing->google_id);
        $this->assertSame('fb-uid-9001', $existing->facebook_id);
        $this->assertSame(1, User::count());

        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), '/me')) {
                return false;
            }
            $expectedProof = hash_hmac('sha256', 'mock-valid-facebook-access-token', 'test-fb-secret');
            return ($request->data()['appsecret_proof'] ?? '') === $expectedProof;
        });
    }

    public function test_facebook_login_supports_verified_phone_only_account_without_email(): void
    {
        Http::fake([
            'https://graph.facebook.com/v19.0/debug_token*' => Http::response([
                'data' => [
                    'app_id' => '1234567890',
                    'is_valid' => true,
                    'user_id' => 'fb-phone-only-777',
                    'expires_at' => time() + 3600,
                ],
            ], 200),
            'https://graph.facebook.com/v19.0/me*' => Http::response([
                'id' => 'fb-phone-only-777',
                'name' => 'Salma Akter',
                'picture' => [
                    'data' => ['url' => 'https://graph.facebook.com/salma.jpg'],
                ],
            ], 200),
        ]);

        $first = $this->postJson('/api/auth/social-login', [
            'provider' => 'facebook',
            'token' => 'mock-fb-phone-only-token-12345',
        ]);

        $first->assertOk()
            ->assertJson([
                'success' => true,
                'is_new_user' => true,
                'user' => [
                    'name' => 'Salma Akter',
                    'email' => null,
                    'is_verified' => true,
                ],
            ]);

        $userId = $first->json('user.id');

        // Returning login finds the same user by facebook_id
        $second = $this->postJson('/api/auth/social-login', [
            'provider' => 'facebook',
            'token' => 'mock-fb-phone-only-token-12345',
        ]);

        $second->assertOk()
            ->assertJson([
                'success' => true,
                'is_new_user' => false,
                'user' => ['id' => $userId],
            ]);

        $this->assertSame(1, User::count());
    }

    public function test_facebook_login_rejects_wrong_app_id(): void
    {
        Http::fake([
            'https://graph.facebook.com/v19.0/debug_token*' => Http::response([
                'data' => [
                    'app_id' => '9999999999',
                    'is_valid' => true,
                    'user_id' => 'fb-uid-attacker',
                    'expires_at' => time() + 3600,
                ],
            ], 200),
        ]);

        $this->postJson('/api/auth/social-login', [
            'provider' => 'facebook',
            'token' => 'mock-foreign-app-fb-token',
        ])->assertStatus(401);

        $this->assertSame(0, User::count());
    }

    public function test_social_only_user_password_login_returns_helpful_message(): void
    {
        User::create([
            'name' => 'Google Only',
            'email' => 'googleonly@example.com',
            'google_id' => 'google-uid-555',
            'phone' => null,
            'password' => null,
            'is_client' => false,
            'is_verified' => true,
            'email_verified_at' => now(),
        ]);

        Http::fake([
            '*' => Http::response(['success' => false], 404),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'googleonly@example.com',
            'password' => 'some-password',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'This account uses Google. Please continue with Google.',
            ]);
    }

    public function test_validation_rejects_unsupported_provider(): void
    {
        $this->postJson('/api/auth/social-login', [
            'provider' => 'twitter',
            'token' => 'some-long-token-value',
        ])->assertStatus(422)
            ->assertJson(['success' => false]);
    }
}
