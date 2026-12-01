<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RewardsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        return view('rewards', [
            'balance' => $user->rewardEntries()->sum('points'),
            'claimedToday' => $user->rewardEntries()->where('travel_date', $this->today())->exists(),
            'entries' => $user->rewardEntries()->latest('id')->paginate(15),
            'coupons' => $user->rewardEntries()->whereNotNull('offer_key')->get()->keyBy('offer_key'),
            'modes' => config('rewards.modes'),
            'offers' => config('rewards.offers'),
        ]);
    }

    public function recordTrip(Request $request): RedirectResponse
    {
        $modes = config('rewards.modes');
        $data = $request->validate([
            'mode' => ['required', 'string', Rule::in(array_keys($modes))],
            'completed' => ['accepted'],
        ]);
        $mode = $modes[$data['mode']];

        DB::transaction(function () use ($request, $mode) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $today = $this->today();

            if ($user->rewardEntries()->where('travel_date', $today)->exists()) {
                throw ValidationException::withMessages(['mode' => 'Você já registrou um trajeto hoje.']);
            }

            $user->rewardEntries()->create([
                'points' => $mode['points'],
                'description' => $mode['label'],
                'travel_date' => $today,
            ]);
        }, 3);

        return redirect()->route('rewards.index')->with('status', "Trajeto registrado. Você ganhou {$mode['points']} pontos.");
    }

    public function redeem(Request $request): RedirectResponse
    {
        $offers = config('rewards.offers');
        $data = $request->validate(['offer' => ['required', 'string', Rule::in(array_keys($offers))]]);
        $key = $data['offer'];
        $offer = $offers[$key];

        DB::transaction(function () use ($request, $key, $offer) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            if ($user->rewardEntries()->where('offer_key', $key)->exists()) {
                return;
            }

            if ($user->rewardEntries()->sum('points') < $offer['points']) {
                throw ValidationException::withMessages(['offer' => 'Seu saldo é insuficiente para esse desconto.']);
            }

            $user->rewardEntries()->create([
                'points' => -$offer['points'],
                'description' => $offer['name'].' · '.$offer['discount'],
                'offer_key' => $key,
                'coupon_code' => 'DEMO-'.Str::upper((string) Str::ulid()),
            ]);
        }, 3);

        return redirect()->route('rewards.index')->with('status', 'Seu cupom está disponível em Descontos.');
    }

    private function today(): string
    {
        return now(config('elomob.timezone'))->toDateString();
    }
}
