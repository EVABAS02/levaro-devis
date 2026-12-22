<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_can_be_created_with_an_address()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/clients', ['name' => 'Batimat', 'email' => 'b@example.com', 'address' => 'Rue 12.345, Cotonou'])
            ->assertStatus(201)
            ->assertJson(['address' => 'Rue 12.345, Cotonou']);

        $this->assertDatabaseHas('clients', ['email' => 'b@example.com', 'address' => 'Rue 12.345, Cotonou']);
    }

    public function test_the_address_is_optional_and_can_be_cleared()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id, 'address' => 'Rue 1']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/clients/{$client->id}", ['address' => null])
            ->assertStatus(200);

        $this->assertNull($client->fresh()->address);
    }

    public function test_a_too_long_address_is_refused()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/clients', ['name' => 'Batimat', 'email' => 'b@example.com', 'address' => str_repeat('a', 256)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('address');
    }
}
