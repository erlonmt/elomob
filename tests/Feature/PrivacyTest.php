<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\TripSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_trip_search_does_not_copy_addresses_into_links_or_cache(): void
    {
        $this->actingAs(User::factory()->create())->get(route('resultados', ['origem' => 'Casa de teste']))
            ->assertOk()->assertDontSee('Casa de teste');

        [$origin, $destination] = $this->connectStops();
        $response = $this->post(route('resultados.search'), [
            'origin_id' => $origin,
            'destination_id' => $destination,
            'departure_at' => '2026-12-01T08:00',
        ]);

        $response->assertOk()->assertSee('Estação A')->assertSee('Estação B')
            ->assertDontSee('origin_id=')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $search = TripSearch::sole();
        $this->assertSame('2026-12-01 11:00:00', $search->departure_at->utc()->toDateTimeString());
        $details = route('detalhes-viagem', $search->itineraries->first());
        $response->assertSee('href="'.$details.'"', false);
        $this->get($details)->assertOk()->assertSee('Estação B')->assertSee('Caminhada');
    }

    public function test_visitors_cannot_search_or_open_itineraries(): void
    {
        $this->get('/')->assertOk()->assertSee('Entrar para pesquisar rotas')->assertDontSee('name="origin_id"', false);
        $this->get(route('resultados'))->assertRedirect(route('login'));
        $this->post(route('resultados.search'))->assertRedirect(route('login'));
        $this->get(route('detalhes-viagem', 1))->assertRedirect(route('login'));
        $this->postJson('/api/trips')->assertUnauthorized();
        $this->getJson('/api/trips/1')->assertUnauthorized();
        $this->assertDatabaseEmpty('trip_searches');
    }

    public function test_invalid_search_does_not_keep_addresses_in_session(): void
    {
        [$origin, $destination] = $this->connectStops();
        $this->actingAs(User::factory()->create())->from(route('resultados'))->post(route('resultados.search'), [
            'origem' => 'Casa de teste',
            'origin_id' => $origin,
            'destination_id' => $destination,
            'departure_at' => 'inválida',
        ])->assertRedirect(route('resultados'))->assertSessionHasErrors('departure_at')
            ->assertSessionMissing('_old_input.origem')->assertSessionMissing('_old_input.origin_id');
    }

    public function test_history_requires_login_and_disables_caching(): void
    {
        $this->get(route('historico'))->assertRedirect(route('login'));

        $response = $this->actingAs(User::factory()->create())->get(route('historico'));
        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_account_search_is_private_and_is_removed_with_the_account(): void
    {
        [$origin, $destination] = $this->connectStops();
        $owner = User::factory()->create();
        $owner->createToken('test');
        $this->actingAs($owner)->post(route('resultados.search'), [
            'origin_id' => $origin, 'destination_id' => $destination,
        ])->assertOk();
        $search = $owner->tripSearches()->sole();
        $details = route('detalhes-viagem', $search->itineraries->first());
        $this->get(route('historico'))->assertOk()->assertSee($details);

        $this->actingAs(User::factory()->create())->get($details)->assertNotFound();
        $this->get(route('historico'))->assertOk()->assertDontSee($details);
        $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('trip_searches', ['id' => $search->id]);
        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    private function connectStops(): array
    {
        $mode = DB::table('transport_modes')->insertGetId(['code' => 'walk', 'name' => 'Caminhada', 'color' => '#123456']);
        $stops = [];
        foreach (['Estação A', 'Estação B'] as $index => $name) {
            $stops[] = DB::table('stops')->insertGetId([
                'name' => $name, 'address' => $name, 'latitude' => -8, 'longitude' => -34 - $index,
                'transport_mode_id' => $mode,
            ]);
        }
        DB::table('connections')->insert([
            'from_stop_id' => $stops[0], 'to_stop_id' => $stops[1], 'transport_mode_id' => $mode,
            'minutes' => 10, 'distance_meters' => 600, 'boarding_fare_cents' => 0,
        ]);

        return $stops;
    }
}
