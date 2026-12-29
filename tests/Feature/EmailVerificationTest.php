<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);
    }

    private function register(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Léon Test',
            'email' => 'nouveau@example.com',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
        ])->assertStatus(201);
    }

    /** Adresse du lien de confirmation, telle que le client la reçoit dans l'e-mail. */
    private function linkSentByMail(): string
    {
        $request = Http::recorded()->first()[0];

        preg_match('/href="([^"]*\/email\/verify\/[^"]+)"/', $request['htmlContent'], $match);

        return html_entity_decode($match[1]);
    }

    public function test_registration_sends_a_confirmation_link_and_leaves_the_account_unconfirmed()
    {
        $this->register();

        Http::assertSent(fn($request) => $request['to'][0]['email'] === 'nouveau@example.com'
            && str_contains($request['htmlContent'], '/email/verify/'));

        $this->assertNull(User::where('email', 'nouveau@example.com')->first()->email_verified_at);
    }

    public function test_an_unconfirmed_account_cannot_log_in()
    {
        $this->register();

        $this->postJson('/api/login', ['email' => 'nouveau@example.com', 'password' => 'motdepasse123'])
            ->assertStatus(403)
            ->assertJson(['needs_verification' => true])
            ->assertJsonMissingPath('token');
    }

    public function test_a_wrong_password_does_not_reveal_that_the_account_is_unconfirmed()
    {
        $this->register();

        $this->postJson('/api/login', ['email' => 'nouveau@example.com', 'password' => 'mauvais'])
            ->assertStatus(422);
    }

    public function test_the_link_confirms_the_account_and_login_then_works()
    {
        $this->register();

        $this->get($this->linkSentByMail())->assertOk();

        $this->assertNotNull(User::where('email', 'nouveau@example.com')->first()->email_verified_at);

        $this->postJson('/api/login', ['email' => 'nouveau@example.com', 'password' => 'motdepasse123'])
            ->assertOk()
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_a_modified_link_is_refused()
    {
        $this->register();

        $this->get($this->linkSentByMail() . 'x')->assertStatus(403);

        $this->assertNull(User::where('email', 'nouveau@example.com')->first()->email_verified_at);
    }

    public function test_a_link_with_the_wrong_hash_is_refused()
    {
        $user = User::factory()->unverified()->create();

        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'user' => $user->id,
            'hash' => sha1('autre@example.com'),
        ]);

        $this->get($link)->assertStatus(403);

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_an_expired_link_is_refused()
    {
        $this->register();
        $link = $this->linkSentByMail();

        $this->travel(25)->hours();

        $this->get($link)->assertStatus(403);

        $this->assertNull(User::where('email', 'nouveau@example.com')->first()->email_verified_at);
    }

    public function test_resend_sends_a_mail_only_to_an_unconfirmed_account()
    {
        $unconfirmed = User::factory()->unverified()->create(['email' => 'attente@example.com']);
        User::factory()->create(['email' => 'confirme@example.com']);

        $this->postJson('/api/email/resend', ['email' => 'confirme@example.com'])->assertStatus(202);
        Http::assertNothingSent();

        $this->postJson('/api/email/resend', ['email' => $unconfirmed->email])->assertStatus(202);
        Http::assertSentCount(1);
        Http::assertSent(fn($request) => $request['to'][0]['email'] === 'attente@example.com');
    }

    public function test_resend_answers_the_same_for_an_unknown_address()
    {
        $this->postJson('/api/email/resend', ['email' => 'inconnu@example.com'])
            ->assertStatus(202)
            ->assertJson(['message' => "Si ce compte existe et n'est pas encore confirmé, un e-mail vient de partir."]);

        Http::assertNothingSent();
    }

    public function test_resend_is_limited_to_five_per_hour_for_the_same_address()
    {
        User::factory()->unverified()->create(['email' => 'attente@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/email/resend', ['email' => 'attente@example.com'])->assertStatus(202);
        }

        $this->postJson('/api/email/resend', ['email' => 'attente@example.com'])->assertStatus(429);
    }

    public function test_registration_still_succeeds_when_brevo_cannot_be_reached()
    {
        Http::fake(['api.brevo.com/*' => Http::response('erreur', 500)]);

        $this->postJson('/api/register', [
            'name' => 'Léon Test',
            'email' => 'nouveau@example.com',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
        ])->assertStatus(201);

        $this->assertDatabaseHas('users', ['email' => 'nouveau@example.com']);
    }
}
