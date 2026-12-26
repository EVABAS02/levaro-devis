<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FreeUnitAndPortalTest extends TestCase
{
    use RefreshDatabase;

    private function projectFor(User $user): Project
    {
        $client = Client::factory()->create(['user_id' => $user->id]);

        return Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
    }

    private function squash(string $html): string
    {
        return preg_replace('/\s+/', ' ', $html);
    }

    public function test_any_unit_written_by_the_user_is_saved_and_an_empty_one_is_stored_as_nothing()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", [
                'items' => [
                    ['description' => 'Pose de prises', 'quantity' => 3, 'unit' => 'points lumineux', 'unit_price' => 5000],
                    ['description' => 'Main d\'oeuvre', 'quantity' => 1, 'unit' => '', 'unit_price' => 20000],
                ],
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('quote_items', ['description' => 'Pose de prises', 'unit' => 'points lumineux']);
        $this->assertDatabaseHas('quote_items', ['description' => 'Main d\'oeuvre', 'unit' => null]);
    }

    public function test_a_unit_longer_than_twenty_characters_is_refused()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", [
                'items' => [['description' => 'X', 'quantity' => 1, 'unit' => str_repeat('a', 21), 'unit_price' => 10]],
            ])
            ->assertStatus(422);
    }

    public function test_the_unit_is_shown_on_the_invoice_only_when_it_was_written()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'status' => 'accepted']);
        $quote->items()->create(['position' => 0, 'description' => 'Pose de prises', 'quantity' => 3, 'unit' => 'points', 'unit_price' => 5000]);
        $quote->items()->create(['position' => 1, 'description' => 'Déplacement', 'quantity' => 1, 'unit' => null, 'unit_price' => 2000]);
        $invoice = $quote->invoice()->create([
            'reference' => 'FAC-2026-0099',
            'amount' => 17000,
            'currency' => 'XOF',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $html = $this->squash(view('invoices.show', ['invoice' => $invoice])->render());

        $this->assertStringContainsString('<td>3 points</td>', $html);
        $this->assertStringContainsString('<td>1</td>', $html);
    }

    public function test_reopening_the_portal_link_after_acceptance_shows_that_the_quote_is_handled()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        Quote::factory()->create(['project_id' => $project->id, 'status' => 'accepted']);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'expires_at' => now()->addDays(14),
        ]);

        $url = URL::temporarySignedRoute('portal.show', $invitation->expires_at, ['invitation' => $invitation->id]);

        $this->get($url)
            ->assertStatus(200)
            ->assertSee('Ce devis a déjà été traité')
            ->assertDontSee('id="signature-canvas"', false);
    }

    public function test_a_portal_link_for_a_project_without_quote_is_not_found()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'expires_at' => now()->addDays(14),
        ]);

        $url = URL::temporarySignedRoute('portal.show', $invitation->expires_at, ['invitation' => $invitation->id]);

        $this->get($url)->assertStatus(404);
    }
}
