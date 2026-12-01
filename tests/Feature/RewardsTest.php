<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_rewards_require_a_signed_in_user(): void
    {
        $this->get(route('rewards.index'))->assertRedirect(route('login'));
        $this->post(route('rewards.trips.store'))->assertRedirect(route('login'));
        $this->post(route('rewards.redeem'))->assertRedirect(route('login'));
    }

    public function test_confirmed_sustainable_trip_earns_points_once_per_recife_day(): void
    {
        $today = now('America/Recife')->startOfDay()->addHours(12);
        $this->travelTo($today);
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('rewards.index'))->assertOk()->assertSee('0 pontos');

        $this->post(route('rewards.trips.store'), ['mode' => 'taxi', 'completed' => '1'])->assertSessionHasErrors('mode');
        $this->post(route('rewards.trips.store'), ['mode' => 'bike'])->assertSessionHasErrors('completed');
        $this->assertDatabaseEmpty('reward_entries');

        $this->post(route('rewards.trips.store'), ['mode' => 'bike', 'completed' => '1', 'points' => 999])
            ->assertRedirect(route('rewards.index'));
        $this->post(route('rewards.trips.store'), ['mode' => 'metro', 'completed' => '1'])->assertSessionHasErrors('mode');
        $this->assertEquals(20, $user->rewardEntries()->sum('points'));

        $this->travelTo($today->copy()->addDay());
        $this->post(route('rewards.trips.store'), ['mode' => 'metro', 'completed' => '1'])
            ->assertRedirect(route('rewards.index'));
        $this->assertEquals(35, $user->rewardEntries()->sum('points'));
    }

    public function test_redemption_debits_only_once_and_shows_the_coupon_only_to_its_owner(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('rewards.redeem'), ['offer' => 'coffee-10'])->assertSessionHasErrors('offer');
        $this->assertDatabaseEmpty('reward_entries');

        $this->post(route('rewards.trips.store'), ['mode' => 'bike', 'completed' => '1']);
        $this->post(route('rewards.redeem'), ['offer' => 'coffee-10'])->assertRedirect(route('rewards.index'));
        $this->post(route('rewards.redeem'), ['offer' => 'coffee-10'])->assertRedirect(route('rewards.index'));

        $coupon = $user->rewardEntries()->where('offer_key', 'coffee-10')->sole();
        $this->assertStringStartsWith('DEMO-', $coupon->coupon_code);
        $this->assertEquals(0, $user->rewardEntries()->sum('points'));
        $this->assertDatabaseCount('reward_entries', 2);
        $this->get(route('rewards.index'))->assertOk()->assertSee($coupon->coupon_code);
        $this->actingAs(User::factory()->create())
            ->get(route('rewards.index'))->assertOk()->assertDontSee($coupon->coupon_code);
    }
}
