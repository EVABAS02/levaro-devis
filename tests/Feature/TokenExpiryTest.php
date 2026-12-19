<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_recent_token_is_accepted()
    {
        $user = User::factory()->create();
        $token = $user->createToken('dashboard')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')->assertStatus(200);
    }

    public function test_a_token_older_than_thirty_days_is_refused()
    {
        $user = User::factory()->create();
        $newToken = $user->createToken('dashboard');
        $newToken->accessToken->forceFill(['created_at' => now()->subDays(31)])->save();

        $this->withToken($newToken->plainTextToken)->getJson('/api/user')->assertStatus(401);
    }
}
