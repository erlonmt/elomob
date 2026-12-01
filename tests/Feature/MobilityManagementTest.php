<?php

namespace Tests\Feature;

use App\Models\Line;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MobilityManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_managers_can_read_or_record_operational_data(): void
    {
        $passenger = User::factory()->create();
        $this->get(route('mobility.management'))->assertRedirect(route('login'));
        $this->post(route('mobility.observations.store'))->assertRedirect(route('login'));
        $this->actingAs($passenger)->get(route('mobility.management'))->assertForbidden();
        $this->post(route('mobility.observations.store'))->assertForbidden();
        $this->get(route('mobility.feedback'))->assertOk();
        $this->assertDatabaseEmpty('mobility_observations');

        $this->artisan('mobility:manager', ['email' => $passenger->email])->assertSuccessful();
        $manager = $passenger->fresh();
        $this->assertTrue($manager->is_mobility_manager);
        $this->assertArrayNotHasKey('is_mobility_manager', $manager->toArray());
        $this->actingAs($manager)->get(route('mobility.management'))->assertOk()->assertSee('Nenhuma avaliação no período');
        $this->artisan('mobility:manager', ['email' => $manager->email, '--revoke' => true])->assertSuccessful();
        $this->actingAs($manager->fresh())->get(route('mobility.management'))->assertForbidden();
    }

    public function test_panel_aggregates_operational_data_and_passenger_feedback_for_the_period(): void
    {
        $today = now('America/Recife')->setDate(2026, 12, 1)->setTime(12, 0);
        $this->travelTo($today);
        $mode = DB::table('transport_modes')->insertGetId(['code' => 'bus', 'name' => 'Ônibus', 'color' => '#123456']);
        $line = Line::create([
            'transport_mode_id' => $mode, 'code' => '801', 'name' => 'Linha Central', 'starts_at' => '05:00:00',
            'ends_at' => '23:00:00', 'frequency_minutes' => 10, 'fare_cents' => 400,
        ]);
        $stop = Stop::create([
            'transport_mode_id' => $mode, 'name' => 'Parada Central', 'address' => 'Avenida de teste',
            'latitude' => -8, 'longitude' => -34,
        ]);
        $manager = User::factory()->create();
        $manager->forceFill(['is_mobility_manager' => true])->save();
        $measurement = [
            'line_id' => $line->id,
            'neighborhood' => 'BOA   VIAGEM',
            'service_date' => $today->toDateString(),
            'hour' => 8,
            'boardings' => 120,
            'peak_load' => 72,
            'vehicle_capacity' => 60,
            'trips_operated' => 4,
            'trips_target' => 8,
        ];

        $this->actingAs($manager)->from(route('mobility.management'))
            ->post(route('mobility.observations.store'), $measurement)
            ->assertRedirect(route('mobility.management'))->assertSessionHasNoErrors();
        $this->post(route('mobility.observations.store'), array_replace($measurement, [
            'neighborhood' => 'boa viagem', 'boardings' => 150,
        ]))->assertSessionHasNoErrors();
        $this->post(route('mobility.observations.store'), array_replace($measurement, [
            'neighborhood' => 'Bairro fora do recorte', 'service_date' => $today->copy()->subDays(10)->toDateString(),
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mobility_observations', 2);

        $passenger = User::factory()->create(['name' => 'Passageiro particular']);
        $this->actingAs($passenger)->post(route('mobility.feedback.store'), ['kind' => 'rating', 'rating' => 2])
            ->assertRedirect(route('mobility.feedback'));
        $this->post(route('mobility.feedback.store'), ['kind' => 'rating', 'rating' => 5])->assertSessionHasNoErrors();
        $this->post(route('mobility.feedback.store'), ['kind' => 'complaint', 'category' => 'delay'])->assertSessionHasNoErrors();
        $this->post(route('mobility.feedback.store'), ['kind' => 'flood', 'stop_id' => $stop->id])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mobility_feedback', 3);

        $response = $this->actingAs($manager)->get(route('mobility.management', ['days' => 7]));
        $response->assertOk()->assertSee('Linha Central')->assertSee('150')->assertSee('08:00–08:59')
            ->assertSee('Boa Viagem')->assertSee('50%')->assertSee('Linhas para avaliar reforço de frota')
            ->assertSee('Atrasos e cancelamentos')->assertSee('Parada Central')->assertSee('100%')->assertSee('5,0/5')
            ->assertDontSee('Bairro Fora Do Recorte')->assertDontSee($passenger->name)->assertDontSee($passenger->email);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get(route('mobility.management', ['days' => 30]))->assertOk()->assertSee('Bairro Fora Do Recorte');
    }
}
