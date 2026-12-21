<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Support\QuoteTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteTypeTest extends TestCase
{
    use RefreshDatabase;

    private function projectFor(User $user): Project
    {
        $client = Client::factory()->create(['user_id' => $user->id]);

        return Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
    }

    public function test_quote_can_be_created_with_a_known_type()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000, 'type' => 'informatique'])
            ->assertStatus(201)
            ->assertJson(['type' => 'informatique']);
    }

    public function test_unknown_quote_type_is_refused()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000, 'type' => 'inconnu'])
            ->assertStatus(422);
    }

    public function test_quote_type_can_be_changed()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'type' => 'travaux']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/quotes/{$quote->id}", ['type' => 'transport'])
            ->assertStatus(200);

        $this->assertSame('transport', $quote->fresh()->type);
    }

    public function test_other_type_requires_a_custom_name()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000, 'type' => 'autre'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['custom_type']);
    }

    public function test_other_type_stores_the_custom_name_and_shows_it()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/quotes", ['amount' => 100000, 'type' => 'autre', 'custom_type' => 'Location de salle'])
            ->assertStatus(201)
            ->assertJson(['type' => 'autre', 'custom_type' => 'Location de salle']);

        $this->assertSame('Location de salle', QuoteTypes::label('autre', 'Location de salle'));
        $this->assertSame('Autre', QuoteTypes::label('autre'));
    }

    public function test_custom_name_is_cleared_when_type_changes()
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'type' => 'autre', 'custom_type' => 'Location de salle']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/quotes/{$quote->id}", ['type' => 'transport'])
            ->assertStatus(200);

        $this->assertNull($quote->fresh()->custom_type);
    }

    public function test_label_falls_back_to_generic_devis()
    {
        $this->assertSame('Devis informatique', QuoteTypes::label('informatique'));
        $this->assertSame('Devis', QuoteTypes::label(null));
        $this->assertCount(31, QuoteTypes::keys());
    }
}
