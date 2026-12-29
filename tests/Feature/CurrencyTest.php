<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Support\Currencies;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_fifty_currencies_are_offered()
    {
        $this->assertCount(50, Currencies::codes());
    }

    /** Les formulaires du tableau de bord sont du HTML statique : leur liste doit rester celle du serveur. */
    public function test_the_forms_offer_the_same_currencies_as_the_server()
    {
        foreach (['dashboard/new-project.html', 'dashboard/edit-project.html'] as $page) {
            preg_match_all('/<option value="([A-Z]{3})">/', file_get_contents(base_path($page)), $matches);

            $this->assertSame(Currencies::codes(), $matches[1], $page);
        }
    }

    public function test_a_project_can_be_created_in_any_offered_currency_and_not_in_another()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);

        foreach (['JPY', 'NGN', 'BRL'] as $code) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/projects', ['client_id' => $client->id, 'name' => 'Projet ' . $code, 'currency' => $code])
                ->assertStatus(201)
                ->assertJson(['currency' => $code]);
        }

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', ['client_id' => $client->id, 'name' => 'Inconnue', 'currency' => 'ZZZ'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('currency');
    }

    public function test_amounts_keep_their_decimals_only_when_they_have_some()
    {
        $this->assertSame('1 000', Money::format(1000));
        $this->assertSame('1 000', Money::format('1000.00'));
        $this->assertSame('12,50', Money::format(12.5));
        $this->assertSame('1 234,57', Money::format(1234.567));
        $this->assertSame('0', Money::format(0));
    }
}
