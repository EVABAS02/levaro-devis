<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class QuoteConditionsTest extends TestCase
{
    use RefreshDatabase;

    private function projectFor(User $user): Project
    {
        $client = Client::factory()->create(['user_id' => $user->id]);

        return Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
    }

    private function acceptUrl(Invitation $invitation): string
    {
        return URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]);
    }

    private function invitationFor(Project $project): Invitation
    {
        return Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'expires_at' => now()->addDays(14),
        ]);
    }

    public function test_quote_defaults_to_thirty_days_validity()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000])
            ->assertStatus(201)
            ->assertJsonPath('valid_days', 30);
    }

    public function test_conditions_are_stored()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", [
                'amount' => 100000,
                'valid_days' => 15,
                'delivery_delay' => '3 semaines',
                'deposit_percent' => 30,
                'payment_terms' => 'Solde à la livraison',
                'terms' => 'Hors hébergement',
            ])
            ->assertStatus(201)
            ->assertJsonPath('valid_days', 15)
            ->assertJsonPath('delivery_delay', '3 semaines')
            ->assertJsonPath('terms', 'Hors hébergement');

        $this->assertEquals(30, $response->json('deposit_percent'));
    }

    public function test_conditions_are_validated()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000, 'valid_days' => 0, 'deposit_percent' => 150])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['valid_days', 'deposit_percent']);
    }

    public function test_branding_saves_identity_and_keeps_it_when_absent()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/user/branding', [
                'company_name' => 'GET',
                'legal_form' => 'SARL',
                'address' => 'Cotonou, Bénin',
                'phone' => '+229 01 00 00 00',
                'tax_id' => '3202012345678',
                'registration_number' => 'RB/COT/20 B 1234',
                'payment_details' => 'Mobile Money : +229 97 00 00 00',
            ])
            ->assertSuccessful();

        $user->refresh();
        $this->assertSame('3202012345678', $user->tax_id);
        $this->assertSame('SARL', $user->legal_form);

        // Un appel qui ne porte que sur le nom ne doit pas effacer l'identité.
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/user/branding', ['company_name' => 'GET Studio'])
            ->assertSuccessful();

        $user->refresh();
        $this->assertSame('GET Studio', $user->company_name);
        $this->assertSame('3202012345678', $user->tax_id);
        $this->assertSame('Mobile Money : +229 97 00 00 00', $user->payment_details);
    }

    public function test_accept_requires_a_signer_name()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000])
            ->assertStatus(201);
        $invitation = $this->invitationFor($project);

        $this->post($this->acceptUrl($invitation))->assertSessionHasErrors('accepted_by_name');

        $this->assertNull($invitation->fresh()->accepted_at);
        $this->assertSame('pending', $project->quotes()->first()->status);
    }

    public function test_accept_stores_signer_name()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000])
            ->assertStatus(201);
        $invitation = $this->invitationFor($project);

        $this->post($this->acceptUrl($invitation), ['accepted_by_name' => 'Jean Client', 'signature' => \Tests\Support\SignatureFixture::png()])->assertStatus(200);

        $quote = $project->quotes()->first();
        $this->assertSame('accepted', $quote->status);
        $this->assertSame('Jean Client', $quote->accepted_by_name);
    }

    public function test_portal_shows_issuer_and_conditions()
    {
        $user = User::factory()->create([
            'company_name' => 'GET',
            'legal_form' => 'SARL',
            'tax_id' => '3202012345678',
            'payment_details' => 'Mobile Money : +229 97 00 00 00',
        ]);
        $project = $this->projectFor($user);
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", [
                'amount' => 100000,
                'deposit_percent' => 30,
                'delivery_delay' => '3 semaines',
                'terms' => 'Hors hébergement',
            ])
            ->assertStatus(201);
        $invitation = $this->invitationFor($project);

        $url = URL::temporarySignedRoute('portal.show', $invitation->expires_at, ['invitation' => $invitation->id]);
        $html = preg_replace('/\s+/', ' ', $this->get($url)->assertStatus(200)->getContent());

        $this->assertStringContainsString('IFU : 3202012345678', $html);
        $this->assertStringContainsString('3 semaines', $html);
        $this->assertStringContainsString('Mobile Money : +229 97 00 00 00', $html);
        $this->assertStringContainsString('Réserves et exclusions', $html);
        $this->assertStringContainsString('Bon pour accord', $html);
    }

    private function quoteWithMethods(User $user, array $methods): Project
    {
        $project = $this->projectFor($user);
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000, 'payment_methods' => $methods])
            ->assertStatus(201);

        return $project;
    }

    public function test_payment_methods_must_come_from_the_list()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000, 'payment_methods' => ['Troc']])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['payment_methods.0']);
    }

    public function test_client_must_choose_one_of_the_offered_methods()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $user = User::factory()->create();
        $project = $this->quoteWithMethods($user, ['Mobile Money', 'Espèces']);
        $invitation = $this->invitationFor($project);
        $payload = ['accepted_by_name' => 'Jean Client', 'signature' => \Tests\Support\SignatureFixture::png()];

        $this->post($this->acceptUrl($invitation), $payload)->assertSessionHasErrors('payment_method');
        $this->post($this->acceptUrl($invitation), $payload + ['payment_method' => 'PayPal'])
            ->assertSessionHasErrors('payment_method');
        $this->assertSame('pending', $project->quotes()->first()->status);
    }

    public function test_chosen_method_is_stored_and_shown_on_invoice_page_and_email()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $user = User::factory()->create();
        $project = $this->quoteWithMethods($user, ['Mobile Money', 'Espèces']);
        $invitation = $this->invitationFor($project);

        $this->post($this->acceptUrl($invitation), ['accepted_by_name' => 'Jean Client', 'signature' => \Tests\Support\SignatureFixture::png(), 'payment_method' => 'Espèces'])
            ->assertStatus(200);

        $quote = $project->quotes()->first();
        $this->assertSame('Espèces', $quote->chosen_payment_method);

        foreach (['invoices.show', 'emails.invoice'] as $template) {
            $html = preg_replace('/\s+/', ' ', view($template, ['invoice' => $quote->invoice])->render());
            $this->assertStringContainsString('Moyen de paiement choisi : Espèces', $html);
        }
    }

    public function test_portal_lists_offered_methods()
    {
        $user = User::factory()->create();
        $project = $this->quoteWithMethods($user, ['Mobile Money', 'Wave']);
        $invitation = $this->invitationFor($project);

        $url = URL::temporarySignedRoute('portal.show', $invitation->expires_at, ['invitation' => $invitation->id]);
        $html = preg_replace('/\s+/', ' ', $this->get($url)->assertStatus(200)->getContent());

        $this->assertStringContainsString('name="payment_method" value="Wave"', $html);
        $this->assertStringContainsString('Moyens de paiement acceptés : Mobile Money, Wave.', $html);
    }
}
