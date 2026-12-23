<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Services\InvoiceSender;
use App\Support\InvoiceColors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InvoicePageTest extends TestCase
{
    use RefreshDatabase;

    private function invoiceFor(array $quoteData = [], array $projectData = [], array $clientData = [], array $userData = []): Invoice
    {
        $user = User::factory()->create($userData + [
            'company_name' => 'Studio Levaro',
            'payment_details' => 'Wave : +229 97 00 00 00',
        ]);
        $client = Client::factory()->create($clientData + [
            'user_id' => $user->id,
            'name' => 'Batimat',
            'email' => 'client@example.com',
            'phone' => '+229 97 12 34 56',
            'address' => 'Rue 12.345, Akpakpa, Cotonou',
        ]);
        $project = Project::factory()->create($projectData + ['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create($quoteData + [
            'project_id' => $project->id,
            'reference' => 'DEV-2026-0001',
            'amount' => 150000,
            'status' => 'accepted',
        ]);

        return $quote->invoice()->create([
            'reference' => 'FAC-2026-0001',
            'amount' => 150000,
            'currency' => 'XOF',
            'status' => 'sent',
            'sent_at' => now(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);
    }

    private function page(Invoice $invoice): string
    {
        return preg_replace('/\s+/', ' ', view('invoices.show', ['invoice' => $invoice->fresh()])->render());
    }

    public function test_accepting_a_quote_sets_the_due_date_thirty_days_ahead()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);

        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'status' => 'pending']);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $client->id,
            'expires_at' => now()->addDays(14),
        ]);

        $this->post(
            URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]),
            ['accepted_by_name' => 'Jean Client', 'signature' => \Tests\Support\SignatureFixture::png()]
        )->assertStatus(200);

        $invoice = $quote->fresh()->invoice;
        $this->assertSame(now()->addDays(Invoice::DUE_DAYS)->toDateString(), $invoice->due_date->toDateString());
    }

    public function test_an_old_invoice_without_due_date_falls_back_to_its_sending_date()
    {
        $invoice = $this->invoiceFor();
        $invoice->update(['due_date' => null, 'sent_at' => '2026-11-10 09:00:00']);

        $this->assertSame('2026-12-10', $invoice->fresh()->dueOn()->toDateString());
        $this->assertStringContainsString('10/12/2026', $this->page($invoice));
    }

    public function test_the_page_shows_the_dates_the_client_and_the_payment_details()
    {
        $invoice = $this->invoiceFor(['payment_terms' => 'Solde à la livraison.', 'terms' => 'Hors hébergement.', 'deposit_percent' => 30]);
        $html = $this->page($invoice);

        $this->assertStringContainsString('FAC-2026-0001', $html);
        $this->assertStringContainsString('DEV-2026-0001', $html);
        $this->assertStringContainsString('Échéance', $html);
        $this->assertStringContainsString(now()->addDays(30)->format('d/m/Y'), $html);
        $this->assertStringContainsString('Tél : +229 97 12 34 56', $html);
        $this->assertStringContainsString('Rue 12.345, Akpakpa, Cotonou', $html);
        $this->assertStringContainsString('Wave : +229 97 00 00 00', $html);
        $this->assertStringContainsString('Solde à la livraison.', $html);
        $this->assertStringContainsString('Hors hébergement.', $html);
        $this->assertStringContainsString('Acompte à la commande (30 %) : 45 000 XOF', $html);
        $this->assertStringContainsString('Solde : 105 000 XOF', $html);
    }

    public function test_the_page_omits_empty_blocks()
    {
        $invoice = $this->invoiceFor([], [], ['phone' => null, 'address' => null], ['payment_details' => null]);
        $html = $this->page($invoice);

        $this->assertStringNotContainsString('Conditions', $html);
        $this->assertStringNotContainsString('Acompte', $html);
        $this->assertStringNotContainsString('Tél :', $html);
        $this->assertStringNotContainsString('Devis accepté par', $html);
    }

    public function test_the_page_shows_who_accepted_the_quote()
    {
        $invoice = $this->invoiceFor(['accepted_by_name' => 'Jean Client', 'responded_at' => '2026-12-22 10:00:00']);

        $this->assertStringContainsString('Devis accepté par Jean Client le 22/12/2026', $this->page($invoice));
    }

    public function test_a_paid_invoice_says_so_and_has_no_deadline_line()
    {
        $invoice = $this->invoiceFor();
        $invoice->update(['status' => 'paid']);
        $html = $this->page($invoice);

        $this->assertStringContainsString('Facture réglée', $html);
        $this->assertStringContainsString('Total réglé', $html);
        $this->assertStringNotContainsString('À régler avant le', $html);
    }

    public function test_the_page_uses_the_project_color_and_readable_text()
    {
        $html = $this->page($this->invoiceFor([], ['color' => '#059669']));

        $this->assertStringContainsString('--main: #059669;', $html);
        $this->assertStringContainsString('--on-main: #0D1B2A;', $html);
        $this->assertStringNotContainsString(InvoiceColors::DEFAULT, $html);
    }

    public function test_the_page_is_laid_out_for_a_single_a4_sheet()
    {
        $html = $this->page($this->invoiceFor());

        $this->assertStringContainsString('size: A4;', $html);
        $this->assertStringContainsString('Imprimer ou enregistrer en PDF', $html);
        $this->assertStringContainsString('noindex', $html);
    }

    public function test_the_signed_link_opens_the_new_page()
    {
        $invoice = $this->invoiceFor();

        $this->get(app(InvoiceSender::class)->onlineUrl($invoice))
            ->assertStatus(200)
            ->assertSee('Montant à payer', false)
            ->assertSee("Signature de l'émetteur", false);
    }

    public function test_the_email_is_a_summary_with_the_amount_the_deadline_and_the_link()
    {
        $invoice = $this->invoiceFor(['chosen_payment_method' => 'Wave']);
        $html = preg_replace('/\s+/', ' ', view('emails.invoice', ['invoice' => $invoice->fresh(), 'onlineUrl' => 'https://exemple.test/facture/1'])->render());

        $this->assertStringContainsString('Bonjour Batimat', $html);
        $this->assertStringContainsString('150 000 XOF', $html);
        $this->assertStringContainsString('À régler avant le ' . now()->addDays(30)->format('d/m/Y'), $html);
        $this->assertStringContainsString('Moyen de paiement choisi : Wave', $html);
        $this->assertStringContainsString('Wave : +229 97 00 00 00', $html);
        $this->assertStringContainsString('Voir la facture en ligne', $html);
        $this->assertStringNotContainsString('Prix unitaire', $html);
    }
}
