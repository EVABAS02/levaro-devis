<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class QuoteAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_accepting_a_quote_creates_an_invoice()
    {
        Mail::fake();

        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create([
            'project_id' => $project->id,
            'reference' => 'DEV-2026-0001',
            'amount' => 150000,
            'status' => 'pending',
        ]);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $client->id,
            'expires_at' => now()->addDays(14),
        ]);

        $acceptUrl = URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]);

        $response = $this->post($acceptUrl, ['accepted_by_name' => 'Jean Client', 'signature' => \Tests\Support\SignatureFixture::png()]);

        $response->assertStatus(200);
        $quote->refresh();
        $this->assertEquals('accepted', $quote->status);
        $this->assertDatabaseHas('invoices', ['quote_id' => $quote->id, 'amount' => 150000]);
    }

    public function test_declining_a_quote_requires_a_reason()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        Quote::factory()->create(['project_id' => $project->id, 'status' => 'pending']);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $client->id,
            'expires_at' => now()->addDays(14),
        ]);

        $declineUrl = URL::temporarySignedRoute('portal.decline', $invitation->expires_at, ['invitation' => $invitation->id]);

        $response = $this->post($declineUrl, []);

        $response->assertSessionHasErrors('reason');
    }
}
