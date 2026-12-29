<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectListTest extends TestCase
{
    use RefreshDatabase;

    private function projectFor(User $user, string $name = 'Projet'): Project
    {
        $client = Client::factory()->create(['user_id' => $user->id]);

        return Project::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'name' => $name]);
    }

    private function invoiceFor(Quote $quote, int $amount, string $currency = 'XOF', bool $direct = false)
    {
        return $quote->invoice()->create([
            'reference' => 'FAC-' . $quote->id,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'sent',
            'direct' => $direct,
            'sent_at' => now(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function test_the_list_is_given_twenty_projects_at_a_time_newest_first()
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 25; $i++) {
            $this->projectFor($user, "Projet {$i}");
        }

        $first = $this->actingAs($user, 'sanctum')->getJson('/api/projects')->assertOk();
        $first->assertJsonCount(20, 'data')->assertJsonPath('data.0.name', 'Projet 25');
        $this->assertNotNull($first->json('next_page_url'));

        $second = $this->actingAs($user, 'sanctum')->getJson('/api/projects?page=2')->assertOk();
        $second->assertJsonCount(5, 'data')->assertJsonPath('data.4.name', 'Projet 1');
        $this->assertNull($second->json('next_page_url'));
    }

    public function test_the_figures_follow_the_latest_quote_of_each_project_and_leave_direct_invoices_out_of_the_rate()
    {
        $user = User::factory()->create();

        // En attente.
        Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'pending', 'amount' => 100]);

        // Accepté.
        $accepted = Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'accepted', 'amount' => 1000]);
        $this->invoiceFor($accepted, 1000);

        // Refusé.
        Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'declined', 'amount' => 200]);

        // Sans devis.
        $this->projectFor($user);

        // Facture directe : acceptée, mais hors du taux d'acceptation.
        $direct = Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'accepted', 'amount' => 500]);
        $this->invoiceFor($direct, 500, 'XOF', true);

        // Seul le devis le plus récent compte : l'ancien devis refusé est remplacé par un devis en attente.
        $renewed = $this->projectFor($user);
        Quote::factory()->create(['project_id' => $renewed->id, 'status' => 'declined', 'amount' => 300]);
        Quote::factory()->create(['project_id' => $renewed->id, 'status' => 'pending', 'amount' => 400]);

        $this->actingAs($user, 'sanctum')->getJson('/api/projects/stats')
            ->assertOk()
            ->assertJson([
                'projects' => 6,
                'pending' => 2,
                // 5 projets hors facture directe, dont 1 accepté : 20 %.
                'acceptance_rate' => 20,
            ]);
    }

    public function test_invoiced_this_month_is_given_per_currency_and_leaves_out_older_invoices()
    {
        $user = User::factory()->create();

        $this->invoiceFor(Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'accepted']), 1000, 'XOF');
        $this->invoiceFor(Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'accepted']), 500, 'XOF', true);
        $this->invoiceFor(Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'accepted']), 200, 'USD');

        $old = $this->invoiceFor(Quote::factory()->create(['project_id' => $this->projectFor($user)->id, 'status' => 'accepted']), 9999, 'EUR');
        $old->forceFill(['created_at' => now()->subMonths(2)])->save();

        $this->actingAs($user, 'sanctum')->getJson('/api/projects/stats')
            ->assertOk()
            ->assertJsonPath('invoiced_this_month', [
                ['currency' => 'USD', 'total' => 200],
                ['currency' => 'XOF', 'total' => 1500],
            ]);
    }

    public function test_the_figures_do_not_count_the_projects_of_other_users()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Quote::factory()->create(['project_id' => $this->projectFor($other)->id, 'status' => 'accepted', 'amount' => 9999]);

        $this->actingAs($user, 'sanctum')->getJson('/api/projects/stats')
            ->assertOk()
            ->assertJson(['projects' => 0, 'pending' => 0, 'acceptance_rate' => 0, 'invoiced_this_month' => []]);
    }
}
