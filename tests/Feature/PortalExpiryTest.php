<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PortalExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function pendingInvitation(): Invitation
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
        Quote::factory()->create(['project_id' => $project->id, 'status' => 'pending']);

        return Invitation::factory()->create([
            'project_id' => $project->id,
            'client_id' => $client->id,
            'expires_at' => now()->addDays(14),
        ]);
    }

    public function test_expired_portal_link_is_refused()
    {
        $invitation = $this->pendingInvitation();

        $url = URL::temporarySignedRoute('portal.show', now()->subMinute(), ['invitation' => $invitation->id]);

        $this->get($url)->assertStatus(403);
    }

    public function test_viewing_the_portal_does_not_mark_the_invitation_as_accepted()
    {
        $invitation = $this->pendingInvitation();

        $url = URL::temporarySignedRoute('portal.show', $invitation->expires_at, ['invitation' => $invitation->id]);

        $this->get($url)->assertStatus(200);

        $this->assertNull($invitation->fresh()->accepted_at);
    }

    public function test_accepting_the_quote_marks_the_invitation_as_accepted()
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);
        $invitation = $this->pendingInvitation();

        $url = URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]);

        $this->post($url, ['accepted_by_name' => 'Jean Client', 'signature' => \Tests\Support\SignatureFixture::png()])->assertStatus(200);

        $this->assertNotNull($invitation->fresh()->accepted_at);
    }
}
