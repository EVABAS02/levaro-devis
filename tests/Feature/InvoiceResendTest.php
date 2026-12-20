<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Services\InvoiceSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InvoiceResendTest extends TestCase
{
    use RefreshDatabase;

    private function invoiceFor(User $user): array
    {
        $client = Client::factory()->create(['user_id' => $user->id, 'email' => 'client@example.com']);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'status' => 'accepted', 'amount' => 150000]);
        $invoice = $quote->invoice()->create([
            'reference' => 'FAC-2026-0001',
            'amount' => 150000,
            'currency' => 'XOF',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return [$project, $quote, $invoice];
    }

    public function test_owner_can_resend_the_invoice_to_the_client()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);

        $user = User::factory()->create();
        [$project, $quote] = $this->invoiceFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes/{$quote->id}/invoice/resend")
            ->assertStatus(200);

        Http::assertSent(function (Request $request) {
            return $request['to'][0]['email'] === 'client@example.com'
                && str_contains($request['htmlContent'], 'FAC-2026-0001')
                && str_contains($request['htmlContent'], '/facture/');
        });
    }

    public function test_resend_reports_a_failed_sending()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'refus'], 401)]);

        $user = User::factory()->create();
        [$project, $quote] = $this->invoiceFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes/{$quote->id}/invoice/resend")
            ->assertStatus(502);
    }

    public function test_quote_without_invoice_cannot_be_resent()
    {
        Http::fake();

        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes/{$quote->id}/invoice/resend")
            ->assertStatus(404);

        Http::assertNothingSent();
    }

    public function test_another_user_cannot_resend_my_invoice()
    {
        Http::fake();

        [$project, $quote] = $this->invoiceFor(User::factory()->create());

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes/{$quote->id}/invoice/resend")
            ->assertStatus(403);

        Http::assertNothingSent();
    }

    public function test_resend_is_rate_limited()
    {
        Http::fake(['api.brevo.com/*' => Http::response([], 201)]);

        $user = User::factory()->create();
        [$project, $quote] = $this->invoiceFor($user);
        $url = "/api/projects/{$project->id}/quotes/{$quote->id}/invoice/resend";

        $this->actingAs($user, 'sanctum');
        for ($i = 0; $i < 10; $i++) {
            $this->postJson($url)->assertStatus(200);
        }

        $this->postJson($url)->assertStatus(429);
    }

    public function test_invoice_page_opens_with_a_valid_link()
    {
        [,, $invoice] = $this->invoiceFor(User::factory()->create());

        $this->get(app(InvoiceSender::class)->onlineUrl($invoice))
            ->assertStatus(200)
            ->assertSee('FAC-2026-0001')
            ->assertSee('Imprimer ou enregistrer', false);
    }

    public function test_invoice_page_refuses_unsigned_and_expired_links()
    {
        [,, $invoice] = $this->invoiceFor(User::factory()->create());

        $this->get("/facture/{$invoice->id}")->assertStatus(403);

        $expired = URL::temporarySignedRoute('invoice.show', now()->subMinute(), ['invoice' => $invoice->id]);
        $this->get($expired)->assertStatus(403);
    }

    public function test_the_email_version_has_no_print_button_but_a_link_to_the_page()
    {
        [,, $invoice] = $this->invoiceFor(User::factory()->create());

        $html = preg_replace('/\s+/', ' ', view('emails.invoice', ['invoice' => $invoice, 'onlineUrl' => 'https://exemple.test/facture/1'])->render());

        $this->assertStringContainsString('Voir la facture en ligne', $html);
        $this->assertStringNotContainsString('Imprimer ou enregistrer', $html);
    }
}
