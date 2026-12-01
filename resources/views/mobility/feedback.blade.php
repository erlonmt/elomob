<x-app-layout>
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="rounded-2xl bg-slate-900 p-6 text-white sm:p-8">
            <h1 class="text-3xl font-extrabold">Participe da mobilidade</h1>
            <p class="mt-2 text-slate-300">Sua avaliação e seus relatos ajudam a equipe a identificar onde o transporte pode melhorar.</p>
        </div>

        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-100 p-4 text-emerald-950">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="rounded-xl bg-red-50 p-4 text-red-900">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <p class="text-sm text-slate-600">Você pode enviar uma contribuição de cada tipo por dia. Se enviar novamente, o registro daquele dia será atualizado. O painel mostra apenas totais por categoria ou parada, sem identificar quem respondeu.</p>
        <div class="grid gap-5 md:grid-cols-3">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-xl font-bold">Avaliar o transporte</h2>
                <form method="POST" action="{{ route('mobility.feedback.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="kind" value="rating">
                    <label for="rating" class="block text-sm font-semibold">Sua satisfação com o transporte</label>
                    <select id="rating" name="rating" required class="w-full rounded-lg border-slate-300">
                        <option value="">Selecione uma nota</option>
                        @foreach ([5 => 'Muito satisfeito', 4 => 'Satisfeito', 3 => 'Neutro', 2 => 'Insatisfeito', 1 => 'Muito insatisfeito'] as $rating => $label)
                            <option value="{{ $rating }}" @selected((string) old('rating') === (string) $rating)>{{ $rating }} · {{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Enviar avaliação</button>
                </form>
            </section>
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-xl font-bold">Registrar reclamação</h2>
                <form method="POST" action="{{ route('mobility.feedback.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="kind" value="complaint">
                    <label for="category" class="block text-sm font-semibold">Motivo da reclamação</label>
                    <select id="category" name="category" required class="w-full rounded-lg border-slate-300">
                        <option value="">Selecione o motivo</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Enviar reclamação</button>
                </form>
            </section>
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-xl font-bold">Relatar alagamento</h2>
                <form method="POST" action="{{ route('mobility.feedback.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="kind" value="flood">
                    <label for="stop_id" class="block text-sm font-semibold">Parada próxima ao alagamento</label>
                    <select id="stop_id" name="stop_id" required class="w-full rounded-lg border-slate-300">
                        <option value="">Selecione a parada</option>
                        @foreach ($stops as $stop)
                            <option value="{{ $stop->id }}" @selected((string) old('stop_id') === (string) $stop->id)>{{ $stop->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Enviar relato</button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
