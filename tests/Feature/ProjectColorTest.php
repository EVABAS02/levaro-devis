<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Support\InvoiceColors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectColorTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_can_be_created_with_a_palette_color()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', ['client_id' => $client->id, 'name' => 'Site', 'color' => '#2563EB'])
            ->assertStatus(201)
            ->assertJson(['color' => '#2563EB']);
    }

    public function test_color_outside_the_palette_is_refused()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', ['client_id' => $client->id, 'name' => 'Site', 'color' => 'red;"><script>'])
            ->assertStatus(422);
    }

    public function test_color_can_be_changed_on_an_existing_project()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'color' => '#2563EB']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}", ['color' => '#BE123C'])
            ->assertStatus(200);

        $this->assertSame('#BE123C', $project->fresh()->color);
    }

    public function test_invoice_email_uses_the_project_color()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'color' => '#BE123C']);
        $quote = Quote::factory()->create(['project_id' => $project->id]);
        $invoice = $quote->invoice()->create([
            'reference' => 'FAC-2026-0001',
            'amount' => $quote->amount,
            'currency' => $quote->currency,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $html = view('emails.invoice', ['invoice' => $invoice])->render();

        $this->assertStringContainsString('#BE123C', $html);
        $this->assertStringNotContainsString(InvoiceColors::DEFAULT, $html);
    }

    public function test_invoice_email_falls_back_to_the_default_color()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id]);
        $invoice = $quote->invoice()->create([
            'reference' => 'FAC-2026-0001',
            'amount' => $quote->amount,
            'currency' => $quote->currency,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $html = view('emails.invoice', ['invoice' => $invoice])->render();

        $this->assertStringContainsString(InvoiceColors::DEFAULT, $html);
    }
}
