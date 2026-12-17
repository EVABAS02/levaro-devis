<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InvitationEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitation_goes_to_client_with_reply_to_and_copy_for_the_user()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $user = User::factory()->create(['email' => 'utilisateur@example.com']);
        $client = Client::factory()->create(['user_id' => $user->id, 'email' => 'client@example.com']);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        Quote::factory()->create(['project_id' => $project->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/invitations")
            ->assertStatus(201)
            ->assertJson(['message' => 'Invitation envoyée.']);

        Http::assertSent(fn($request) => $request['to'][0]['email'] === 'client@example.com'
            && $request['replyTo']['email'] === 'utilisateur@example.com'
            && $request['bcc'][0]['email'] === 'utilisateur@example.com');
    }

    public function test_no_copy_when_client_and_user_share_the_same_address()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);

        $user = User::factory()->create(['email' => 'meme@example.com']);
        $client = Client::factory()->create(['user_id' => $user->id, 'email' => 'meme@example.com']);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        Quote::factory()->create(['project_id' => $project->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/invitations")
            ->assertStatus(201);

        Http::assertSent(fn($request) => ! isset($request['bcc']));
    }
}
