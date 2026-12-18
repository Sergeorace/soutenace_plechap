<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    private const TEL = '+22890000001';

    public function test_request_otp_returns_dev_code_in_local(): void
    {
        $response = $this->postJson('/api/v1/auth/otp/request', ['telephone' => self::TEL]);

        $response->assertOk()
            ->assertJsonStructure(['message', 'dev_code'])
            ->assertJsonPath('dev_code', fn ($v) => is_string($v) && strlen($v) === 6);
    }

    public function test_verify_otp_creates_user_and_tokens(): void
    {
        $code = $this->postJson('/api/v1/auth/otp/request', ['telephone' => self::TEL])
            ->json('dev_code');

        $response = $this->postJson('/api/v1/auth/otp/verify', [
            'telephone' => self::TEL,
            'code' => $code,
            'plateforme' => 'android',
            'nom_appareil' => 'Pixel 8',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'access_token', 'refresh_token', 'token_type', 'expires_in',
                'utilisateur' => ['id', 'telephone', 'statut', 'roles'],
            ]);

        $this->assertDatabaseHas('utilisateur', ['telephone' => self::TEL, 'statut' => 'actif']);
        $this->assertDatabaseHas('appareil', ['plateforme' => 'android']);
        $this->assertDatabaseHas('session', ['revoquee' => false]);
    }

    public function test_verify_otp_wrong_code_fails(): void
    {
        $this->postJson('/api/v1/auth/otp/request', ['telephone' => self::TEL]);

        $this->postJson('/api/v1/auth/otp/verify', [
            'telephone' => self::TEL,
            'code' => '000000',
        ])->assertUnprocessable();
    }

    public function test_verify_otp_expired_or_missing_fails(): void
    {
        $this->postJson('/api/v1/auth/otp/verify', [
            'telephone' => self::TEL,
            'code' => '123456',
        ])->assertUnprocessable();
    }

    public function test_refresh_rotates_tokens(): void
    {
        $code = $this->postJson('/api/v1/auth/otp/request', ['telephone' => self::TEL])
            ->json('dev_code');
        $tokens = $this->postJson('/api/v1/auth/otp/verify', [
            'telephone' => self::TEL,
            'code' => $code,
        ])->json();

        $response = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $tokens['refresh_token'],
        ]);

        $response->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
        $this->assertNotSame($tokens['refresh_token'], $response->json('refresh_token'));

        // L'ancien refresh est révoqué
        $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $tokens['refresh_token'],
        ])->assertUnprocessable();
    }

    public function test_me_requires_auth(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_me_returns_user_with_token(): void
    {
        $code = $this->postJson('/api/v1/auth/otp/request', ['telephone' => self::TEL])
            ->json('dev_code');
        $tokens = $this->postJson('/api/v1/auth/otp/verify', [
            'telephone' => self::TEL,
            'code' => $code,
        ])->json();

        $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('utilisateur.telephone', self::TEL);
    }
}
