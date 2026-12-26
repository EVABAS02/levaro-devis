<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ExpiredTokenCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_login_deletes_expired_tokens_and_keeps_valid_ones()
    {
        $user = User::factory()->create(['password' => bcrypt('motdepasse1')]);
        $other = User::factory()->create();

        $expired = $other->createToken('dashboard');
        $expired->accessToken->forceFill(['created_at' => now()->subMinutes((int) config('sanctum.expiration') + 60)])->save();
        $valid = $other->createToken('dashboard');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'motdepasse1'])->assertOk();

        $this->assertNull(PersonalAccessToken::find($expired->accessToken->id));
        $this->assertNotNull(PersonalAccessToken::find($valid->accessToken->id));
    }

    public function test_the_cleanup_runs_at_most_once_an_hour()
    {
        $user = User::factory()->create(['password' => bcrypt('motdepasse1')]);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'motdepasse1'])->assertOk();

        $expired = $user->createToken('dashboard');
        $expired->accessToken->forceFill(['created_at' => now()->subMinutes((int) config('sanctum.expiration') + 60)])->save();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'motdepasse1'])->assertOk();

        $this->assertNotNull(PersonalAccessToken::find($expired->accessToken->id));
    }
}
