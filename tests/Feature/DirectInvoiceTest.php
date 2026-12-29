<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DirectInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Installation électrique',
            'client_name' => 'Madame Adjovi',
            'currency' => 'XOF',
            'color' => '#2563EB',
            'items' => [
                ['description' => 'Pose de prises', 'quantity' => 3, 'unit' => 'points', 'unit_price' => 10000],
                ['description' => 'Déplacement', 'quantity' => 1, 'unit' => '', 'unit_price' => 5000],
            ],
        ], $overrides);
    }

    /** Texte de la page sans la mise en forme du code source. */
    private function text(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags($html)));
    }

    public function test_a_direct_invoice_is_created_for_a_client_without_phone_or_email()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload());

        $response->assertStatus(201)
            ->assertJsonPath('invoice.reference', 'FAC-' . now()->format('Y') . '-0001')
            ->assertJsonPath('client_has_email', false);

        $client = Client::firstWhere('name', 'Madame Adjovi');
        $this->assertNull($client->email);
        $this->assertNull($client->phone);

        $invoice = Invoice::firstOrFail();
        $this->assertTrue($invoice->direct);
        $this->assertSame('sent', $invoice->status);
        $this->assertEquals(35000, $invoice->amount);
        $this->assertSame('accepted', $invoice->quote->status);
        $this->assertSame($user->id, $invoice->quote->project->user_id);
        $this->assertSame('#2563EB', $invoice->quote->project->color);
        $this->assertCount(2, $invoice->quote->items);
    }

    public function test_the_total_is_computed_by_the_server_with_discount_then_tax()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload([
            'discount_type' => 'percent',
            'discount_value' => 10,
            'tax_rate' => 18,
            'amount' => 1,
        ]))->assertStatus(201);

        // 35 000 - 10 % = 31 500 ; TVA 18 % = 5 670 ; total 37 170.
        $this->assertEquals(37170, Invoice::firstOrFail()->amount);
    }

    public function test_the_invoice_page_shows_the_unit_and_no_quote_or_email_line()
    {
        $user = User::factory()->create();

        $url = $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload())
            ->assertStatus(201)->json('invoice_url');

        $page = $this->get($url)->assertOk()->getContent();
        $text = $this->text($page);

        $this->assertStringContainsString('Madame Adjovi', $text);
        $this->assertStringContainsString('3 points', $text);
        $this->assertStringContainsString('35 000 XOF', $text);
        // Pas de référence de devis ni de « bon pour accord » : la facture ne vient pas d'un devis envoyé.
        $this->assertStringNotContainsString('Devis DIR', $text);
        $this->assertStringNotContainsString('DIR-', $text);
        $this->assertStringNotContainsString('bon pour accord', $text);
        $this->assertStringContainsString('Imprimer ou enregistrer en PDF', $text);
    }

    public function test_due_choices_set_the_due_date_and_receipt_is_written_in_words()
    {
        $user = User::factory()->create();

        foreach ([7, 15, 30] as $days) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/direct-invoices', $this->payload(['issued_on' => '2026-03-10', 'due_days' => $days]))
                ->assertStatus(201);
        }
        $dates = Invoice::orderBy('id')->get()->map(fn($invoice) => $invoice->due_date->toDateString())->all();
        $this->assertSame(['2026-03-17', '2026-03-25', '2026-04-09'], $dates);

        $url = $this->actingAs($user, 'sanctum')
            ->postJson('/api/direct-invoices', $this->payload(['issued_on' => '2026-03-10', 'due_days' => 0]))
            ->json('invoice_url');
        $text = $this->text($this->get($url)->getContent());

        $this->assertStringContainsString('À réception', $text);
        $this->assertStringContainsString('à réception de la facture', $text);
        $this->assertStringContainsString('10/03/2026', $text);
    }

    public function test_due_days_default_to_thirty_and_other_values_are_refused()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload(['issued_on' => '2026-03-10']))->assertStatus(201);
        $this->assertSame('2026-04-09', Invoice::firstOrFail()->due_date->toDateString());

        $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload(['due_days' => 10]))->assertStatus(422);
        $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload(['issued_on' => '1999-01-01']))->assertStatus(422);
        $this->assertSame(1, Invoice::count());
    }

    public function test_invalid_data_is_refused_and_nothing_is_created()
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/direct-invoices', $this->payload(['items' => []]))->assertStatus(422);
        $this->postJson('/api/direct-invoices', $this->payload(['client_name' => '']))->assertStatus(422);
        $this->postJson('/api/direct-invoices', $this->payload(['name' => '']))->assertStatus(422);
        $this->postJson('/api/direct-invoices', $this->payload(['client_email' => 'pas-un-email']))->assertStatus(422);
        $this->postJson('/api/direct-invoices', $this->payload(['color' => '#123456']))->assertStatus(422);
        $this->postJson('/api/direct-invoices', $this->payload(['discount_type' => 'percent', 'discount_value' => 150]))->assertStatus(422);
        $this->postJson('/api/direct-invoices', $this->payload(['items' => [['description' => 'x', 'quantity' => 0, 'unit_price' => 5]]]))->assertStatus(422);
        $this->postJson('/api/direct-invoices', $this->payload(['items' => [['description' => 'x', 'quantity' => 1, 'unit' => str_repeat('a', 21), 'unit_price' => 5]]]))->assertStatus(422);

        $this->assertSame(0, Client::count());
        $this->assertSame(0, Project::count());
        $this->assertSame(0, Quote::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_a_guest_cannot_create_or_preview_an_invoice()
    {
        $this->postJson('/api/direct-invoices', $this->payload())->assertStatus(401);
        $this->postJson('/api/direct-invoices/preview', $this->payload())->assertStatus(401);
    }

    public function test_numbering_follows_existing_invoices_and_leaves_quote_numbers_alone()
    {
        $user = User::factory()->create();
        $year = now()->format('Y');

        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'status' => 'accepted']);
        $quote->invoice()->create(['reference' => "FAC-{$year}-0007", 'amount' => 1000, 'currency' => 'XOF', 'status' => 'sent', 'sent_at' => now()]);

        $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload())
            ->assertStatus(201)->assertJsonPath('invoice.reference', "FAC-{$year}-0008");

        $newProject = $this->actingAs($user, 'sanctum')->postJson('/api/projects', [
            'client_id' => $client->id,
            'name' => 'Site web',
        ])->json('id');
        $this->actingAs($user, 'sanctum')->postJson("/api/projects/{$newProject}/quotes", ['amount' => 5000])
            ->assertStatus(201)->assertJsonPath('reference', "DEV-{$year}-0001");
    }

    public function test_the_preview_renders_the_real_invoice_page_without_saving_anything()
    {
        $user = User::factory()->create(['company_name' => 'Électricité Dossou']);

        $html = $this->actingAs($user, 'sanctum')
            ->postJson('/api/direct-invoices/preview', $this->payload(['due_days' => 7]))
            ->assertOk()->json('html');
        $text = $this->text($html);

        $this->assertStringContainsString('Électricité Dossou', $text);
        $this->assertStringContainsString('Madame Adjovi', $text);
        $this->assertStringContainsString('3 points', $text);
        $this->assertStringContainsString('35 000 XOF', $text);
        // L'aperçu n'a pas de bouton d'impression.
        $this->assertStringNotContainsString('Imprimer ou enregistrer', $text);

        $this->assertSame(0, Client::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_the_preview_accepts_a_form_that_is_still_being_filled()
    {
        $user = User::factory()->create();

        $text = $this->text($this->actingAs($user, 'sanctum')
            ->postJson('/api/direct-invoices/preview', ['items' => [['description' => 'Peinture', 'quantity' => 2, 'unit_price' => 1500]]])
            ->assertOk()->json('html'));

        $this->assertStringContainsString('Nom du client', $text);
        $this->assertStringContainsString('Peinture', $text);

        $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices/preview', ['items' => []])->assertStatus(422);
    }

    public function test_the_preview_escapes_what_was_typed()
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user, 'sanctum')
            ->postJson('/api/direct-invoices/preview', $this->payload(['client_name' => '<script>alert(1)</script>']))
            ->json('html');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_a_client_without_email_cannot_receive_the_invoice_by_email()
    {
        Http::fake();
        $user = User::factory()->create();

        $created = $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload())->json();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$created['project_id']}/quotes/{$created['quote_id']}/invoice/resend")
            ->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_a_client_with_an_email_can_receive_the_invoice()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);
        $user = User::factory()->create();

        $created = $this->actingAs($user, 'sanctum')
            ->postJson('/api/direct-invoices', $this->payload(['client_email' => 'adjovi@example.com']))->json();
        $this->assertTrue($created['client_has_email']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$created['project_id']}/quotes/{$created['quote_id']}/invoice/resend")
            ->assertOk();

        Http::assertSent(fn(Request $request) => $request['to'][0]['email'] === 'adjovi@example.com');
    }

    public function test_the_owner_can_get_a_link_to_the_invoice_and_others_cannot()
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();

        $created = $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload())->json();
        $linkPath = "/api/projects/{$created['project_id']}/quotes/{$created['quote_id']}/invoice/link";

        $url = $this->actingAs($user, 'sanctum')->getJson($linkPath)->assertOk()->json('url');
        $this->get($url)->assertOk();

        $this->actingAs($stranger, 'sanctum')->getJson($linkPath)->assertStatus(403);
    }

    public function test_the_project_list_tells_which_invoices_are_direct()
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload())->assertStatus(201);

        $this->actingAs($user, 'sanctum')->getJson('/api/projects')
            ->assertOk()
            ->assertJsonPath('data.0.quotes.0.invoice.direct', true)
            ->assertJsonPath('data.0.client.email', null);
    }

    public function test_the_page_of_an_invoice_from_a_normal_quote_is_unchanged()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id, 'email' => 'normal@example.com']);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'status' => 'accepted', 'reference' => 'DEV-2026-0042']);
        $invoice = $quote->invoice()->create([
            'reference' => 'FAC-2026-0042',
            'amount' => 1000,
            'currency' => 'XOF',
            'status' => 'sent',
            'sent_at' => now(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);

        $text = $this->text($this->get(app(\App\Services\InvoiceSender::class)->onlineUrl($invoice))->assertOk()->getContent());

        $this->assertStringContainsString('DEV-2026-0042', $text);
        $this->assertStringContainsString('normal@example.com', $text);
        $this->assertStringNotContainsString('À réception', $text);
        $this->assertStringContainsString('À régler avant le', $text);
    }

    public function test_payment_methods_terms_and_received_deposit_are_saved_and_shown()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload([
            'payment_methods' => ['Mobile Money', 'Espèces'],
            'payment_terms' => 'Solde à la livraison.',
            'deposit_received' => 10000,
        ]))->assertStatus(201);

        $invoice = Invoice::firstOrFail();
        $this->assertEquals(10000, $invoice->deposit_received);
        $this->assertEquals(35000, $invoice->amount);
        $this->assertSame('sent', $invoice->status);
        $this->assertSame(['Mobile Money', 'Espèces'], $invoice->quote->payment_methods);

        $text = $this->text($this->get($response->json('invoice_url'))->getContent());

        $this->assertStringContainsString('Moyens de paiement acceptés : Mobile Money, Espèces', $text);
        $this->assertStringContainsString('Solde à la livraison.', $text);
        $this->assertStringContainsString('Acompte reçu', $text);
        $this->assertStringContainsString('Solde dû', $text);
        // 35 000 moins 10 000 d'acompte.
        $this->assertStringContainsString('25 000 XOF', $text);
    }

    public function test_without_deposit_or_methods_the_page_keeps_its_usual_lines()
    {
        $user = User::factory()->create();

        $url = $this->actingAs($user, 'sanctum')->postJson('/api/direct-invoices', $this->payload())
            ->assertStatus(201)->json('invoice_url');
        $text = $this->text($this->get($url)->getContent());

        $this->assertStringContainsString('Total à payer', $text);
        $this->assertStringNotContainsString('Acompte reçu', $text);
        $this->assertStringNotContainsString('Solde dû', $text);
        $this->assertStringNotContainsString('Moyens de paiement acceptés', $text);
    }

    public function test_a_deposit_above_the_total_is_refused_and_nothing_is_created()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/direct-invoices', $this->payload(['deposit_received' => 36000]))
            ->assertStatus(422);

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Client::count());
    }

    public function test_a_deposit_equal_to_the_total_makes_the_invoice_paid()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/direct-invoices', $this->payload(['deposit_received' => 35000]))
            ->assertStatus(201);

        $this->assertSame('paid', Invoice::firstOrFail()->status);
    }

    public function test_unknown_or_repeated_payment_methods_and_negative_deposit_are_refused()
    {
        $user = User::factory()->create();

        foreach (
            [
                ['payment_methods' => ['Troc']],
                ['payment_methods' => ['Wave', 'Wave']],
                ['deposit_received' => -1],
            ] as $overrides
        ) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/direct-invoices', $this->payload($overrides))
                ->assertStatus(422);
        }

        $this->assertSame(0, Invoice::count());
    }

    public function test_every_color_of_the_twenty_color_palette_is_accepted()
    {
        $user = User::factory()->create();

        foreach (['#78350F', '#111827', '#C2410C'] as $color) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/direct-invoices', $this->payload(['color' => $color]))
                ->assertStatus(201);
        }

        $this->assertSame(3, Invoice::count());
    }
}
