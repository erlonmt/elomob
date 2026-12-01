<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_trip_search_does_not_copy_addresses_into_links_or_cache(): void
    {
        $this->get(route('resultados', ['origem' => 'Casa de teste']))
            ->assertOk()->assertDontSee('Casa de teste');

        $response = $this->post(route('resultados.search'), [
            'origem' => 'Casa de teste',
            'destino' => 'Endereço de teste',
            'data' => '2026-12-01',
        ]);

        $response->assertOk()->assertSee('Casa de teste')->assertSee('Endereço de teste')
            ->assertSee('href="'.route('detalhes-viagem').'"', false)
            ->assertDontSee('origem=')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_invalid_search_does_not_keep_addresses_in_session(): void
    {
        $this->from(route('resultados'))->post(route('resultados.search'), [
            'origem' => 'Casa de teste',
            'destino' => 'Endereço de teste',
            'data' => 'inválida',
        ])->assertRedirect(route('resultados'))->assertSessionHasErrors('data')
            ->assertSessionMissing('_old_input.origem')->assertSessionMissing('_old_input.destino');
    }

    public function test_history_requires_login_and_disables_caching(): void
    {
        $this->get(route('historico'))->assertRedirect(route('login'));

        $response = $this->actingAs(User::factory()->create())->get(route('historico'));
        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
