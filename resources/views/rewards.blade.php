<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-8">
        <section class="flex flex-wrap items-end justify-between gap-5 rounded-2xl bg-slate-900 p-6 text-white sm:p-8" aria-labelledby="rewards-title">
            <div>
                <h1 id="rewards-title" class="text-3xl font-extrabold">Recompensas</h1>
                <p class="mt-2 text-slate-300">Registre seus trajetos sustentáveis e troque pontos por descontos.</p>
            </div>
            <div class="rounded-xl bg-emerald-100 px-5 py-3 text-emerald-950">
                <p class="text-sm font-semibold">Saldo disponível</p>
                <p class="text-2xl font-extrabold">{{ number_format($balance, 0, ',', '.') }} pontos</p>
            </div>
        </section>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-6" aria-labelledby="trip-title">
            <h2 id="trip-title" class="text-xl font-bold text-slate-900">Registrar trajeto de hoje</h2>
            <p class="mt-2 text-sm text-slate-600">Você pode registrar um trajeto por dia. O registro é feito por você.</p>

            @if ($claimedToday)
                <p class="mt-4 font-semibold text-emerald-800">O trajeto de hoje já foi registrado.</p>
            @else
                <form method="POST" action="{{ route('rewards.trips.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="reward-mode" class="mb-1 block text-sm font-semibold">Meio de transporte utilizado</label>
                        <select id="reward-mode" name="mode" required class="w-full rounded-lg border-slate-300 sm:w-auto">
                            <option value="">Selecione um meio de transporte</option>
                            @foreach ($modes as $key => $mode)
                                <option value="{{ $key }}" @selected(old('mode') === $key)>{{ $mode['label'] }} (+{{ $mode['points'] }} pontos)</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="completed" value="1" @checked(old('completed')) required class="rounded border-slate-300">
                        Confirmo que fiz esse trajeto hoje.
                    </label>
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">Registrar trajeto</button>
                </form>
            @endif
        </section>

        <section aria-labelledby="offers-title">
            <h2 id="offers-title" class="text-xl font-bold text-slate-900">Descontos</h2>
            <p class="mt-2 text-sm text-slate-600">Ofertas demonstrativas, com um resgate por oferta. Os cupons são válidos apenas nesta simulação.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach ($offers as $key => $offer)
                    @php($coupon = $coupons->get($key))
                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5">
                        <h3 class="text-lg font-bold text-slate-900">{{ $offer['name'] }}</h3>
                        <p class="mt-1 text-slate-600">{{ $offer['discount'] }}</p>
                        <p class="mt-3 font-semibold text-emerald-800">{{ $offer['points'] }} pontos</p>
                        @if ($coupon)
                            <p class="mt-3 text-sm font-semibold">Seu cupom</p>
                            <code class="break-all rounded-lg bg-slate-100 p-2 text-sm text-slate-900">{{ $coupon->coupon_code }}</code>
                        @elseif ($balance >= $offer['points'])
                            <form method="POST" action="{{ route('rewards.redeem') }}" class="mt-3">
                                @csrf
                                <input type="hidden" name="offer" value="{{ $key }}">
                                <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800" aria-label="Resgatar desconto em {{ $offer['name'] }}">Resgatar desconto</button>
                            </form>
                        @else
                            <p class="mt-3 text-sm text-slate-600">Saldo insuficiente para resgatar.</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6" aria-labelledby="statement-title">
            <h2 id="statement-title" class="text-xl font-bold text-slate-900">Extrato de pontos</h2>
            <ul class="mt-3 divide-y divide-slate-200">
                @forelse ($entries as $entry)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <div>
                            <p class="font-semibold">{{ $entry->description }}</p>
                            <p class="text-sm text-slate-600">{{ $entry->created_at->timezone(config('elomob.timezone'))->format('d/m/Y') }}</p>
                            @if ($entry->coupon_code)
                                <code class="break-all text-sm">{{ $entry->coupon_code }}</code>
                            @endif
                        </div>
                        <span class="shrink-0 font-semibold {{ $entry->points > 0 ? 'text-emerald-800' : 'text-slate-700' }}">{{ sprintf('%+d', $entry->points) }} pts</span>
                    </li>
                @empty
                    <li class="py-3 text-slate-600">Seus registros e resgates aparecerão aqui.</li>
                @endforelse
            </ul>
            <div class="mt-3">{{ $entries->links() }}</div>
        </section>
    </div>
</x-app-layout>
