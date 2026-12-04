<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientActifTest extends TestCase
{
    use RefreshDatabase;

    public function test_decocher_client_actif_desactive_le_client(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $owner->id]);
        $owner->update(['boutique_id' => $boutique->id]);
        $client = Client::create(['nom' => 'Koné', 'prenom' => 'Ali', 'email' => 'ali@test.local',
            'boutique_id' => $boutique->id, 'user_id' => $owner->id, 'actif' => true]);

        // Une case décochée n'est pas envoyée par le navigateur : le client doit passer inactif
        $this->actingAs($owner->fresh())
            ->put(route('clients.update', $client), ['nom' => 'Koné', 'prenom' => 'Ali', 'email' => 'ali@test.local'])
            ->assertRedirect(route('clients.index'));

        $this->assertFalse((bool) $client->fresh()->actif);

        $this->actingAs($owner->fresh())
            ->put(route('clients.update', $client), ['nom' => 'Koné', 'prenom' => 'Ali', 'email' => 'ali@test.local', 'actif' => '1']);

        $this->assertTrue((bool) $client->fresh()->actif);
    }
}
