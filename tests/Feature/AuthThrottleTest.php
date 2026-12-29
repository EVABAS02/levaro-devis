<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_blocked_after_five_failed_attempts()
    {
        User::factory()->create(['email' => 'cible@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'cible@example.com', 'password' => 'mauvais'])
                ->assertStatus(422);
        }

        $this->postJson('/api/login', ['email' => 'cible@example.com', 'password' => 'mauvais'])
            ->assertStatus(429);
    }

    public function test_register_is_blocked_after_ten_accounts_from_the_same_address()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/register', [
                'name' => "Utilisateur {$i}",
                'email' => "utilisateur{$i}@example.com",
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
            ])->assertStatus(201);
        }

        $this->postJson('/api/register', [
            'name' => 'Onzieme',
            'email' => 'onzieme@example.com',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
        ])->assertStatus(429);
    }
}
