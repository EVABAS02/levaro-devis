<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Support\QuoteTotals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class QuoteItemsTest extends TestCase
{
    use RefreshDatabase;

    private function projectFor(User $user): Project
    {
        $client = Client::factory()->create(['user_id' => $user->id]);

        return Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
    }

    private function lines(): array
    {
        return [
            ['description' => 'Design', 'quantity' => 2, 'unit' => 'jour', 'unit_price' => 200000],
            ['description' => 'Logo', 'quantity' => 1, 'unit' => null, 'unit_price' => 100000],
        ];
    }

    public function test_totals_follow_discount_then_tax_order()
    {
        $totals = QuoteTotals::compute($this->lines(), 'percent', 10, 18);

        $this->assertSame(500000.0, $totals['subtotal']);
        $this->assertSame(50000.0, $totals['discount_amount']);
        $this->assertSame(81000.0, $totals['tax_amount']);
        $this->assertSame(531000.0, $totals['amount']);
    }

    public function test_fixed_discount_cannot_exceed_subtotal()
    {
        $totals = QuoteTotals::compute($this->lines(), 'fixed', 9999999, 0);

        $this->assertSame(0.0, $totals['amount']);
    }

    public function test_quote_with_lines_gets_server_computed_total()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", [
                'amount' => 1, // ignoré : le serveur recalcule
                'items' => $this->lines(),
                'discount_type' => 'percent',
                'discount_value' => 10,
                'tax_rate' => 18,
            ])
            ->assertStatus(201)
            ->assertJsonCount(2, 'items');

        $this->assertEquals(531000, $response->json('amount'));

        $this->assertDatabaseCount('quote_items', 2);
    }

    public function test_quote_without_lines_still_works_with_amount_only()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 150000, 'tax_rate' => 18])
            ->assertStatus(201)
            ->assertJsonPath('tax_rate', null);

        $this->assertEquals(150000, $response->json('amount'));
    }

    public function test_amount_is_required_when_there_are_no_lines()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", [])
            ->assertStatus(422);
    }

    public function test_invalid_lines_and_settings_are_refused()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $url = "/api/projects/{$project->id}/quotes";

        $this->actingAs($user, 'sanctum');

        $this->postJson($url, ['items' => [['description' => 'X', 'quantity' => 0, 'unit_price' => 10]]])->assertStatus(422);
        $this->postJson($url, ['items' => [['description' => 'X', 'quantity' => 1, 'unit_price' => -5]]])->assertStatus(422);
        $this->postJson($url, ['items' => [['description' => '', 'quantity' => 1, 'unit_price' => 5]]])->assertStatus(422);
        $this->postJson($url, ['items' => $this->lines(), 'tax_rate' => 7])->assertStatus(422);
        $this->postJson($url, ['items' => $this->lines(), 'discount_type' => 'percent', 'discount_value' => 150])->assertStatus(422);
    }

    public function test_updating_lines_replaces_them_and_recomputes_total()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $url = "/api/projects/{$project->id}/quotes";

        $this->actingAs($user, 'sanctum');
        $quoteId = $this->postJson($url, ['items' => $this->lines()])->json('id');

        $response = $this->putJson("{$url}/{$quoteId}", [
            'items' => [['description' => 'Site web', 'quantity' => 1, 'unit_price' => 300000]],
            'tax_rate' => 18,
        ])
            ->assertStatus(200)
            ->assertJsonCount(1, 'items');

        $this->assertEquals(354000, $response->json('amount'));

        $this->assertDatabaseCount('quote_items', 1);
    }

    public function test_changing_the_discount_alone_recomputes_from_existing_lines()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $url = "/api/projects/{$project->id}/quotes";

        $this->actingAs($user, 'sanctum');
        $quoteId = $this->postJson($url, ['items' => $this->lines(), 'tax_rate' => 18])->json('id');

        $response = $this->putJson("{$url}/{$quoteId}", ['discount_type' => 'fixed', 'discount_value' => 100000])
            ->assertStatus(200);

        $this->assertEquals(472000, $response->json('amount'));
    }

    public function test_a_processed_quote_cannot_be_modified()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'status' => 'accepted']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/quotes/{$quote->id}", ['amount' => 1])
            ->assertStatus(409);
    }

    public function test_another_user_cannot_add_lines_to_my_quote()
    {
        $owner = User::factory()->create();
        $project = $this->projectFor($owner);
        $quote = Quote::factory()->create(['project_id' => $project->id]);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson("/api/projects/{$project->id}/quotes/{$quote->id}", ['items' => $this->lines()])
            ->assertStatus(403);
    }

    public function test_invoice_page_shows_the_lines_and_the_total()
    {
        Mail::fake();

        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum');
        $this->postJson("/api/projects/{$project->id}/quotes", [
            'items' => $this->lines(),
            'discount_type' => 'percent',
            'discount_value' => 10,
            'tax_rate' => 18,
        ])->assertStatus(201);

        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'expires_at' => now()->addDays(14),
        ]);
        $this->post(URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]), ['accepted_by_name' => 'Jean Client', 'signature' => \Tests\Support\SignatureFixture::png()])
            ->assertStatus(200);

        $invoice = $project->quotes()->first()->invoice;
        $this->assertEquals(531000, $invoice->amount);

        // Espaces et retours à la ligne normalisés : un formateur de code peut couper le texte du HTML sans changer l'affichage.
        $html = preg_replace('/\s+/', ' ', view('invoices.show', ['invoice' => $invoice])->render());
        $this->assertStringContainsString('Design', $html);
        $this->assertStringContainsString('Logo', $html);
        $this->assertStringContainsString('Remise (10 %)', $html);
        $this->assertStringContainsString('TVA (18 %)', $html);
        $this->assertStringContainsString('531 000', $html);
    }

    public function test_invoice_page_of_a_simple_quote_still_renders()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'amount' => 150000]);
        $invoice = $quote->invoice()->create(['reference' => 'FAC-2026-0001', 'amount' => 150000, 'currency' => 'XOF', 'status' => 'sent']);

        $html = view('invoices.show', ['invoice' => $invoice])->render();

        $this->assertStringContainsString($project->name, $html);
        $this->assertStringContainsString('150 000', $html);
        $this->assertStringNotContainsString('Sous-total', $html);
    }
}
