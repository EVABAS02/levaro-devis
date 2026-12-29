<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_only_sees_their_own_projects()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create(['user_id' => $userA->id]);
        Project::factory()->create(['user_id' => $userA->id, 'client_id' => $clientA->id, 'name' => 'Projet de A']);

        $clientB = Client::factory()->create(['user_id' => $userB->id]);
        Project::factory()->create(['user_id' => $userB->id, 'client_id' => $clientB->id, 'name' => 'Projet de B']);

        $response = $this->actingAs($userA, 'sanctum')->getJson('/api/projects');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Projet de A'])
            ->assertJsonMissing(['name' => 'Projet de B']);
    }

    public function test_user_cannot_view_another_users_project_directly()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['user_id' => $userB->id]);
        $projectB = Project::factory()->create(['user_id' => $userB->id, 'client_id' => $clientB->id]);

        $response = $this->actingAs($userA, 'sanctum')->getJson("/api/projects/{$projectB->id}");

        $response->assertStatus(403);
    }
}
