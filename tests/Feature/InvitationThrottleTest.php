<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InvitationThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_cannot_send_more_than_twenty_invitations_per_hour()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        Quote::factory()->create(['project_id' => $project->id, 'status' => 'pending']);

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($user, 'sanctum')
                ->postJson("/api/projects/{$project->id}/invitations")
                ->assertStatus(201);
        }

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/invitations")
            ->assertStatus(429);
    }
}
