<x-app-layout>
    <section class="mx-auto max-w-4xl space-y-4">
        <h1 class="text-3xl font-extrabold">Histórico de buscas</h1>
        <a href="{{ route('resultados') }}" class="inline-block font-semibold text-blue-700">Nova busca</a>

        @forelse ($searches as $search)
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-bold">{{ $search->origin->name }} → {{ $search->destination->name }}</h2>
                <p class="text-sm text-slate-600">{{ $search->created_at->timezone(config('elomob.timezone'))->format('d/m/Y H:i') }}</p>
                <ul class="mt-3 space-y-2">
                    @foreach ($search->itineraries as $itinerary)
                        <li>
                            <a class="font-semibold text-blue-700" href="{{ route('detalhes-viagem', $itinerary) }}">
                                {{ $itinerary->criterion->label() }} · {{ $itinerary->total_minutes }} min
                            </a>
                        </li>
                    @endforeach
                </ul>
            </article>
        @empty
            <p class="rounded-2xl bg-white p-5 text-slate-600">Seus trajetos planejados aparecerão aqui.</p>
        @endforelse

        {{ $searches->links() }}
    </section>
</x-app-layout>