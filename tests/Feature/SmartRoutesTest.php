<?php

namespace Tests\Feature;

use App\Models\Itinerary;
use App\Models\TripSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rota anti-alagamento, lotação prevista, melhor hora para sair e paradas
 * perto de mim, sobre redes pequenas montadas em cada teste.
 */
class SmartRoutesTest extends TestCase
{
    use RefreshDatabase;

    private const MORNING = '2026-12-01T08:00';

    private User $user;

    private int $walk;

    private int $bus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->walk = DB::table('transport_modes')->insertGetId(['code' => 'walk', 'name' => 'Caminhada', 'color' => '#526b74']);
        $this->bus = DB::table('transport_modes')->insertGetId(['code' => 'bus', 'name' => 'Ônibus', 'color' => '#028090']);
    }

    public function test_route_avoids_a_flooded_stop_and_says_so(): void
    {
        // A → B → D é o caminho mais rápido; A → C → D é o desvio.
        [$a, $b, $c, $d] = $this->stops(['A', 'Ponte B', 'Rua C', 'D']);
        $this->walkLink($a, $b, 5);
        $this->walkLink($b, $d, 5);
        $this->walkLink($a, $c, 10);
        $this->walkLink($c, $d, 10);
        $this->reportFlood($b, times: 2);

        $response = $this->search($a, $d)->assertOk()
            ->assertSee('Desviamos de alagamento')
            ->assertSee('Ponte B (2 relatos)');

        $search = TripSearch::sole();
        $this->assertSame([$b], $search->insights['flood']['avoided']);
        $this->assertSame(20, $search->itineraries->firstWhere('criterion.value', 'fastest')->total_minutes);
        $response->assertDontSee('Atenção a alagamento no caminho');
    }

    public function test_route_through_flood_is_kept_with_a_warning_when_there_is_no_detour(): void
    {
        [$a, $b, $d] = $this->stops(['A', 'Ponte B', 'D']);
        $this->walkLink($a, $b, 5);
        $this->walkLink($b, $d, 5);
        $this->reportFlood($b);

        $this->search($a, $d)->assertOk()
            ->assertSee('Atenção a alagamento no caminho')
            ->assertSee('Ponte B (1 relato)')
            ->assertDontSee('Desviamos de alagamento');

        $this->assertSame([$b], TripSearch::sole()->insights['flood']['on_route']);
    }

    public function test_old_flood_reports_are_ignored(): void
    {
        [$a, $b, $c, $d] = $this->stops(['A', 'Ponte B', 'Rua C', 'D']);
        $this->walkLink($a, $b, 5);
        $this->walkLink($b, $d, 5);
        $this->walkLink($a, $c, 10);
        $this->walkLink($c, $d, 10);
        $this->reportFlood($b, daysAgo: 5);

        $this->search($a, $d)->assertOk()->assertDontSee('alagamento');
        $this->assertSame(10, TripSearch::sole()->itineraries->firstWhere('criterion.value', 'fastest')->total_minutes);
    }

    public function test_flooded_destination_is_warned(): void
    {
        [$a, $d] = $this->stops(['A', 'Cais D']);
        $this->walkLink($a, $d, 5);
        $this->reportFlood($d);

        $this->search($a, $d)->assertOk()
            ->assertSee('Alagamento na origem ou no destino')
            ->assertSee('Cais D (1 relato)');
    }

    public function test_crowding_forecast_shows_on_results_and_details(): void
    {
        [$a, $d] = $this->stops(['A', 'D']);
        $line = $this->busLine('081', '05:00', '23:00', frequency: 10);
        $this->busLink($a, $d, $line, 20);

        // Às 8h a linha passou da capacidade em 3 de 3 registros.
        foreach ([1, 2, 3] as $day) {
            $this->observe($line, hour: 8, daysAgo: $day, peakLoad: 95, capacity: 80);
        }

        $this->search($a, $d)->assertOk()->assertSee('Costuma lotar às 8h');

        $itinerary = Itinerary::first();
        $this->get(route('detalhes-viagem', $itinerary))->assertOk()->assertSee('Costuma lotar às 8h');
    }

    public function test_crowding_needs_enough_samples(): void
    {
        [$a, $d] = $this->stops(['A', 'D']);
        $line = $this->busLine('081', '05:00', '23:00', frequency: 10);
        $this->busLink($a, $d, $line, 20);
        $this->observe($line, hour: 8, daysAgo: 1, peakLoad: 95, capacity: 80);

        $this->search($a, $d)->assertOk()->assertDontSee('Costuma lotar');
    }

    public function test_suggests_a_better_departure_before_the_service_starts(): void
    {
        // A linha só começa às 8h30: saindo às 8h, a pessoa espera 30 min na
        // parada (45 min no total). Saindo às 8h30, espera a meia frequência,
        // 5 min (20 min no total).
        [$a, $d] = $this->stops(['A', 'D']);
        $line = $this->busLine('042', '08:30', '23:00', frequency: 10);
        $this->busLink($a, $d, $line, 15);

        $this->search($a, $d)->assertOk()
            ->assertSee('Melhor hora para sair: 08:30.')
            ->assertSee('A viagem leva 20 min, 25 min a menos, com chegada às 08:50.');
    }

    public function test_warns_when_a_line_is_about_to_close(): void
    {
        [$a, $d] = $this->stops(['A', 'D']);
        $line = $this->busLine('099', '05:00', '08:30', frequency: 10);
        $this->busLink($a, $d, $line, 15);

        $this->search($a, $d)->assertOk()->assertSee('A linha 099 encerra às 08:30.');
    }

    public function test_details_show_timeline_and_let_the_rider_choose_where_to_board(): void
    {
        // A linha 081 passa por A, B e C; a pessoa vai de B até D (a pé de C).
        [$a, $b, $c, $d] = $this->stops(['Parada A', 'Parada B', 'Parada C', 'Destino D']);
        $line = $this->busLine('081', '05:00', '23:00', frequency: 10);
        $this->busLink($a, $b, $line, 5);
        $this->busLink($b, $c, $line, 6);
        $this->walkLink($c, $d, 4);

        $this->search($b, $d)->assertOk()->assertSee('Escolher esta opção');
        $itinerary = Itinerary::where('criterion', 'fastest')->sole();

        $response = $this->get(route('detalhes-viagem', $itinerary))->assertOk()
            ->assertSee('Seu trajeto')
            ->assertSeeInOrder(['08:05', 'Ônibus', '081', 'Parada B → Parada C', '08:11', 'Caminhada', 'Parada C → Destino D', '08:15', 'Chegada em Destino D'])
            ->assertSee('Onde você vai pegar o ônibus?')
            ->assertSee('Embarque deste trajeto')
            ->assertSee('Embarcar aqui')
            ->assertSee('google.com/maps/dir/', false);

        // A opção "Parada A" refaz a busca saindo de lá, com o mesmo destino e horário.
        $response->assertSee('name="origin_id" value="'.$a.'"', false)
            ->assertSee('name="departure_at" value="2026-12-01T08:00"', false);

        $this->post(route('resultados.search'), ['origin_id' => $a, 'destination_id' => $d, 'departure_at' => self::MORNING])
            ->assertOk()->assertSee('De <strong>Parada A</strong> para <strong>Destino D</strong>', false);
    }

    public function test_pages_carry_the_brand_and_entry_effect(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('images/elomob-logo-horizontal.png', false)
            ->assertSee('images/favicon-32.png', false)
            ->assertSee('elomob-splash', false)
            ->assertSee('css/elomob-ui.css', false);

        $this->get(route('login'))->assertOk()->assertSee('images/elomob-logo.png', false);
    }

    public function test_search_form_offers_the_nearest_stop_button(): void
    {
        $this->stops(['A']);

        $this->actingAs($this->user)->get(route('resultados'))->assertOk()
            ->assertSee('Usar minha localização')
            ->assertSee('data-nearby-stop', false);
    }

    private function search(int $origin, int $destination)
    {
        return $this->actingAs($this->user)->post(route('resultados.search'), [
            'origin_id' => $origin,
            'destination_id' => $destination,
            'departure_at' => self::MORNING,
        ]);
    }

    /** @return list<int> */
    private function stops(array $names): array
    {
        return array_map(fn (string $name) => DB::table('stops')->insertGetId([
            'name' => $name, 'address' => $name, 'latitude' => -8.05, 'longitude' => -34.9,
            'transport_mode_id' => $this->walk,
        ]), $names);
    }

    private function walkLink(int $from, int $to, int $minutes): void
    {
        DB::table('connections')->insert([
            'from_stop_id' => $from, 'to_stop_id' => $to, 'transport_mode_id' => $this->walk,
            'minutes' => $minutes, 'distance_meters' => $minutes * 80, 'boarding_fare_cents' => 0,
        ]);
    }

    private function busLine(string $code, string $start, string $end, int $frequency): int
    {
        return DB::table('lines')->insertGetId([
            'transport_mode_id' => $this->bus, 'code' => $code, 'name' => "Linha {$code}",
            'starts_at' => $start, 'ends_at' => $end, 'frequency_minutes' => $frequency, 'fare_cents' => 430,
        ]);
    }

    private function busLink(int $from, int $to, int $line, int $minutes): void
    {
        DB::table('connections')->insert([
            'from_stop_id' => $from, 'to_stop_id' => $to, 'transport_mode_id' => $this->bus, 'line_id' => $line,
            'minutes' => $minutes, 'distance_meters' => $minutes * 400,
        ]);
    }

    private function reportFlood(int $stop, int $times = 1, int $daysAgo = 0): void
    {
        $date = now(config('elomob.timezone'))->subDays($daysAgo)->toDateString();

        for ($i = 0; $i < $times; $i++) {
            DB::table('mobility_feedback')->insert([
                'user_id' => User::factory()->create()->id, 'stop_id' => $stop, 'reported_on' => $date,
                'kind' => 'flood', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function observe(int $line, int $hour, int $daysAgo, int $peakLoad, int $capacity): void
    {
        DB::table('mobility_observations')->insert([
            'line_id' => $line, 'neighborhood' => 'centro',
            'service_date' => now(config('elomob.timezone'))->subDays($daysAgo)->toDateString(),
            'hour' => $hour, 'boardings' => 100, 'peak_load' => $peakLoad, 'vehicle_capacity' => $capacity,
            'trips_operated' => 4, 'trips_target' => 4, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
