<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrossUserAccessTest extends TestCase
{
    use RefreshDatabase;

    private function projectWithQuote(User $owner, float $amount = 100000): array
    {
        $client = Client::factory()->create(['user_id' => $owner->id]);
        $project = Project::factory()->create(['user_id' => $owner->id, 'client_id' => $client->id]);
        $quote = Quote::factory()->create(['project_id' => $project->id, 'amount' => $amount]);

        return [$client, $project, $quote];
    }

    public function test_user_can_read_and_update_own_quote()
    {
        $user = User::factory()->create();
        [, $project, $quote] = $this->projectWithQuote($user);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$project->id}/quotes/{$quote->id}")
            ->assertStatus(200);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/quotes/{$quote->id}", ['amount' => 120000])
            ->assertStatus(200);

        $this->assertEquals(120000, $quote->fresh()->amount);
    }

    public function test_user_cannot_read_another_users_quote_through_own_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        [, $projectA] = $this->projectWithQuote($userA);
        [,, $quoteB] = $this->projectWithQuote($userB);

        $this->actingAs($userA, 'sanctum')
            ->getJson("/api/projects/{$projectA->id}/quotes/{$quoteB->id}")
            ->assertStatus(404);
    }

    public function test_user_cannot_update_another_users_quote_through_own_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        [, $projectA] = $this->projectWithQuote($userA);
        [,, $quoteB] = $this->projectWithQuote($userB, 100000);

        $this->actingAs($userA, 'sanctum')
            ->putJson("/api/projects/{$projectA->id}/quotes/{$quoteB->id}", ['amount' => 1])
            ->assertStatus(404);

        $this->assertEquals(100000, $quoteB->fresh()->amount);
    }

    public function test_user_cannot_create_a_project_for_another_users_client()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $clientB = Client::factory()->create(['user_id' => $userB->id]);

        $this->actingAs($userA, 'sanctum')
            ->postJson('/api/projects', ['client_id' => $clientB->id, 'name' => 'Projet piégé'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('client_id');

        $this->assertDatabaseMissing('projects', ['name' => 'Projet piégé']);
    }

    public function test_user_can_create_a_project_for_own_client()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', ['client_id' => $client->id, 'name' => 'Mon projet'])
            ->assertStatus(201);
    }

    public function test_two_users_can_each_create_a_quote_without_reference_collision()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        [, $projectA] = $this->projectWithQuote($userA);
        $clientB = Client::factory()->create(['user_id' => $userB->id]);
        $projectB = Project::factory()->create(['user_id' => $userB->id, 'client_id' => $clientB->id]);

        $this->actingAs($userA, 'sanctum')
            ->postJson("/api/projects/{$projectA->id}/quotes", ['amount' => 50000])
            ->assertStatus(201);

        $this->actingAs($userB, 'sanctum')
            ->postJson("/api/projects/{$projectB->id}/quotes", ['amount' => 50000])
            ->assertStatus(201);

        $references = Quote::pluck('reference');
        $this->assertCount($references->count(), $references->unique());
    }
}
