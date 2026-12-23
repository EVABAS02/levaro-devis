<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\Support\SignatureFixture;
use Tests\TestCase;

class SignatureTest extends TestCase
{
    use RefreshDatabase;

    private function pendingQuote(): array
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);

        $user = User::factory()->create(['company_name' => 'Studio Levaro']);
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'status' => 'pending']);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $client->id,
            'expires_at' => now()->addDays(14),
        ]);
        $url = URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]);

        return [$user, $quote, $invitation, $url];
    }

    private function invoicePage(Quote $quote): string
    {
        return preg_replace('/\s+/', ' ', view('invoices.show', ['invoice' => $quote->invoice()->first()])->render());
    }

    public function test_accepting_a_quote_stores_the_client_signature()
    {
        [, $quote,, $url] = $this->pendingQuote();

        $this->post($url, ['accepted_by_name' => 'Jean Client', 'signature' => SignatureFixture::png()])
            ->assertStatus(200);

        $this->assertSame(SignatureFixture::png(), $quote->fresh()->accepted_signature);
        $this->assertSame('accepted', $quote->fresh()->status);
    }

    public function test_a_quote_cannot_be_accepted_without_a_signature()
    {
        [, $quote, $invitation, $url] = $this->pendingQuote();

        $this->post($url, ['accepted_by_name' => 'Jean Client'])->assertSessionHasErrors('signature');

        $this->assertSame('pending', $quote->fresh()->status);
        $this->assertNull($invitation->fresh()->accepted_at);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_an_invalid_signature_is_refused()
    {
        [, $quote,, $url] = $this->pendingQuote();

        $invalid = [
            'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            'data:image/png;base64,' . base64_encode('<script>alert(1)</script>'),
            'data:image/png;base64,AAAA',
            'data:image/png;base64,' . str_repeat('A', 200000),
            'pas une image',
        ];

        foreach ($invalid as $signature) {
            $this->post($url, ['accepted_by_name' => 'Jean Client', 'signature' => $signature])
                ->assertSessionHasErrors('signature');
        }

        $this->assertSame('pending', $quote->fresh()->status);
    }

    public function test_the_portal_page_shows_a_signature_pad()
    {
        [,, $invitation] = $this->pendingQuote();
        $html = $this->get(URL::temporarySignedRoute('portal.show', $invitation->expires_at, ['invitation' => $invitation->id]))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('id="signature-canvas"', $html);
        $this->assertStringContainsString('name="signature"', $html);
    }

    public function test_the_invoice_page_shows_both_signatures()
    {
        [$user, $quote,, $url] = $this->pendingQuote();
        $user->update(['signature' => SignatureFixture::png()]);

        $this->post($url, ['accepted_by_name' => 'Jean Client', 'signature' => SignatureFixture::png()])->assertStatus(200);
        $html = $this->invoicePage($quote);

        $this->assertStringContainsString('alt="Signature du client"', $html);
        $this->assertStringContainsString('alt="Signature de l\'émetteur"', $html);
        $this->assertSame(2, substr_count($html, SignatureFixture::png()));
    }

    public function test_the_invoice_page_has_no_image_when_nobody_signed()
    {
        [, $quote,, $url] = $this->pendingQuote();
        $this->post($url, ['accepted_by_name' => 'Jean Client', 'signature' => SignatureFixture::png()])->assertStatus(200);
        $quote->update(['accepted_signature' => null]);
        $html = $this->invoicePage($quote);

        $this->assertStringNotContainsString('alt="Signature du client"', $html);
        $this->assertStringNotContainsString('alt="Signature de l\'émetteur"', $html);
        $this->assertStringContainsString('Signature de l\'émetteur', $html);
        $this->assertStringContainsString('Devis accepté par Jean Client', $html);
    }

    public function test_the_issuer_can_save_and_remove_a_signature()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/user/branding', ['signature' => SignatureFixture::png()])
            ->assertStatus(200)
            ->assertJson(['has_signature' => true]);
        $this->assertSame(SignatureFixture::png(), $user->fresh()->signature);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/user/branding', ['signature' => null])
            ->assertStatus(200)
            ->assertJson(['has_signature' => false]);
        $this->assertNull($user->fresh()->signature);
    }

    public function test_a_branding_call_without_signature_keeps_it()
    {
        $user = User::factory()->create(['signature' => SignatureFixture::png()]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/user/branding', ['company_name' => 'Studio Levaro'])
            ->assertStatus(200);

        $this->assertSame(SignatureFixture::png(), $user->fresh()->signature);
    }

    public function test_an_invalid_issuer_signature_is_refused()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/user/branding', ['signature' => 'data:image/png;base64,AAAA'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('signature');
    }

    public function test_the_drawing_is_not_sent_with_the_user_but_can_be_read_separately()
    {
        $user = User::factory()->create(['signature' => SignatureFixture::png()]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/user')
            ->assertStatus(200)
            ->assertJsonMissingPath('signature')
            ->assertJson(['has_signature' => true]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/user/signature')
            ->assertStatus(200)
            ->assertJson(['signature' => SignatureFixture::png()]);
    }

    public function test_the_quote_api_does_not_leak_the_client_signature()
    {
        [$user, $quote] = $this->pendingQuote();
        $quote->update(['accepted_signature' => SignatureFixture::png()]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$quote->project_id}/quotes/{$quote->id}")
            ->assertStatus(200)
            ->assertJsonMissingPath('accepted_signature');
    }

    public function test_another_user_cannot_read_my_signature()
    {
        $owner = User::factory()->create(['signature' => SignatureFixture::png()]);
        $other = User::factory()->create();

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/user/signature')
            ->assertStatus(200)
            ->assertJson(['signature' => null]);
        $this->assertNotNull($owner->fresh()->signature);
    }
}
