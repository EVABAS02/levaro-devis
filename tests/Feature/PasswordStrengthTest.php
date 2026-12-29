<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PasswordStrengthTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $password)
    {
        return $this->postJson('/api/register', [
            'name' => 'Léon Test',
            'email' => 'fort@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_a_password_shorter_than_ten_characters_is_refused()
    {
        $this->register('abcde1234')->assertStatus(422)->assertJsonValidationErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'fort@example.com']);
    }

    public function test_a_password_without_digit_or_without_letter_is_refused()
    {
        $this->register('uniquementdeslettres')->assertStatus(422)->assertJsonValidationErrors('password');
        $this->register('12345678901234')->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_a_password_with_ten_characters_a_letter_and_a_digit_is_accepted()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $this->register('motdepasse1')->assertStatus(201);
    }
}
