<?php

namespace Tests\Feature;

use App\Models\AuthProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthProviderEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_tokens_are_encrypted_in_the_database_and_decrypted_by_the_model(): void
    {
        $user = User::factory()->create();

        $provider = AuthProvider::create([
            'user_id' => $user->id,
            'provider' => 'facebook',
            'nickname' => 'test',
            'avatar' => '',
            'provider_id' => 'provider-user-id',
            'token' => 'sensitive-provider-token',
            'login_at' => now(),
        ]);

        $storedToken = DB::table('auth_providers')->where('id', $provider->id)->value('token');

        $this->assertNotSame('sensitive-provider-token', $storedToken);
        $this->assertSame('sensitive-provider-token', $provider->fresh()->token);
    }
}
