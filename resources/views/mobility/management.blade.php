<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-6">
        <section class="flex flex-wrap items-end justify-between gap-5 rounded-2xl bg-slate-900 p-6 text-white sm:p-8">
            <div>
                <h1 class="text-3xl font-extrabold">Gestão de mobilidade</h1>
                <p class="mt-2 text-slate-300">Registros operacionais e contribuições de passageiros.</p>
            </div>
            <form method="GET" action="{{ route('mobility.management') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="days" class="block text-sm text-slate-200">Período analisado</label>
                    <select id="days" name="days" class="mt-1 rounded-lg border-slate-400 bg-white text-slate-900">
                        @foreach ([7, 30, 90] as $option)
                            <option value="{{ $option }}" @selected($days === $option)>Últimos {{ $option }} dias</option>
                        @endforeach
                    </select>
                </div>
                <button class="rounded-lg bg-emerald-200 px-4 py-2 font-semibold text-emerald-950">Aplicar</button>
            </form>
        </section>

        <p class="text-sm text-slate-600">{{ $start->format('d/m/Y') }} a {{ $end->format('d/m/Y') }} · Horário do Recife</p>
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

        @php($responses = (int) $satisfaction->responses)
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
            <h2 class="text-xl font-bold text-emerald-950">Satisfação dos passageiros</h2>
            @if ($responses > 0)
                @php($positive = (int) $satisfaction->positive)
                <dl class="mt-4 flex flex-wrap gap-x-10 gap-y-3 text-emerald-950">
                    <div><dt class="text-sm">Avaliações positivas (4 ou 5)</dt><dd class="text-3xl font-extrabold">{{ number_format(100 * $positive / $responses, 0, ',', '.') }}%</dd></div>
                    <div><dt class="text-sm">Nota média</dt><dd class="text-3xl font-extrabold">{{ number_format($satisfaction->average, 1, ',', '.') }}/5</dd></div>
                    <div><dt class="text-sm">Respostas</dt><dd class="text-3xl font-extrabold">{{ $responses }}</dd></div>
                </dl>
                <p class="mt-3 text-sm text-emerald-900">Avaliações voluntárias dos usuários do ELOMOB no período.</p>
            @else
                <p class="mt-2 text-sm text-emerald-900">Nenhuma avaliação no período.</p>
            @endif
        </section>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-mobility-table title="Linhas com maior demanda"
                description="Embarques nos recortes observados, somados por linha."
                :columns="['Linha', 'Embarques', 'Registros']"
                :rows="$demand->map(fn ($row) => [$row->code.' · '.$row->name, $row->total, $row->samples])"
                empty="Nenhum registro operacional no período." />
            <x-mobility-table title="Horários de superlotação"
                description="Faixas em que ao menos um registro teve pico acima da capacidade do veículo."
                :columns="['Faixa horária', 'Acima da capacidade', 'Registros com serviço']"
                :rows="$crowding->map(fn ($row) => [sprintf('%02d:00–%02d:59', $row->hour, $row->hour), $row->overloaded, $row->samples])"
                empty="Nenhum caso de superlotação registrado no período." />
            <x-mobility-table title="Bairros com baixa oferta"
                description="Bairros observados em que o total de viagens ficou abaixo da meta registrada."
                :columns="['Bairro', 'Realizadas', 'Meta', '% da meta']"
                :rows="$coverage->map(fn ($row) => [Illuminate\Support\Str::title($row->neighborhood), $row->operated, $row->target, number_format(100 * $row->operated / $row->target, 0, ',', '.').'%'])"
                empty="Nenhum bairro com oferta abaixo da meta nos registros do período." />
            <x-mobility-table title="Linhas para avaliar reforço de frota"
                description="Prioriza superlotação e viagens abaixo da meta. A decisão depende de avaliação operacional."
                :columns="['Linha', 'Registros com superlotação', 'Viagens abaixo da meta']"
                :rows="$fleet->map(fn ($row) => [$row->code.' · '.$row->name, $row->overloaded, $row->missing])"
                empty="Nenhuma linha sinalizada pelos registros do período." />
            <x-mobility-table title="Principais reclamações"
                description="Contribuições de passageiros agrupadas por motivo."
                :columns="['Motivo', 'Relatos']"
                :rows="$complaints->map(fn ($row) => [$categories[$row->category] ?? $row->category, $row->total])"
                empty="Nenhuma reclamação no período." />
            <x-mobility-table title="Pontos com relatos de alagamento"
                description="Paradas mais relatadas. Os relatos aguardam verificação em campo."
                :columns="['Parada', 'Relatos', 'Mais recente']"
                :rows="$floods->map(fn ($row) => [$row->name.' · '.$row->address, $row->total, \Illuminate\Support\Carbon::parse($row->last_report)->format('d/m/Y')])"
                empty="Nenhum alagamento relatado no período." />
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="text-xl font-bold text-slate-900">Registro operacional</h2>
            <p class="mt-1 text-sm text-slate-600">Registre uma faixa de uma hora por linha e bairro, com embarques e viagens nesse recorte. Salvar a mesma faixa atualiza o registro.</p>
            <form method="POST" action="{{ route('mobility.observations.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                <label class="text-sm font-semibold">Linha
                    <select name="line_id" required class="mt-1 block w-full rounded-lg border-slate-300">
                        <option value="">Selecione a linha</option>
                        @foreach ($lines as $line)
                            <option value="{{ $line->id }}" @selected((string) old('line_id') === (string) $line->id)>{{ $line->code }} · {{ $line->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold">Bairro
                    <input name="neighborhood" value="{{ old('neighborhood') }}" maxlength="100" required class="mt-1 block w-full rounded-lg border-slate-300">
                </label>
                <label class="text-sm font-semibold">Data
                    <input type="date" name="service_date" value="{{ old('service_date', $end->toDateString()) }}" max="{{ $end->toDateString() }}" required class="mt-1 block w-full rounded-lg border-slate-300">
                </label>
                @foreach ([
                    ['hour', 'Hora inicial (0 a 23)', 0, 23],
                    ['boardings', 'Embarques na faixa', 0, 100000],
                    ['peak_load', 'Passageiros a bordo no veículo mais cheio', 0, 10000],
                    ['vehicle_capacity', 'Capacidade desse veículo', 1, 10000],
                    ['trips_operated', 'Viagens realizadas', 0, 1000],
                    ['trips_target', 'Meta de viagens', 1, 1000],
                ] as [$field, $label, $min, $max])
                    <label class="text-sm font-semibold">{{ $label }}
                        <input type="number" name="{{ $field }}" value="{{ old($field) }}" min="{{ $min }}" max="{{ $max }}" required class="mt-1 block w-full rounded-lg border-slate-300">
                    </label>
                @endforeach
                <div class="sm:col-span-2 lg:col-span-3">
                    <button type="submit" class="rounded-lg bg-blue-700 px-5 py-2 font-semibold text-white">Salvar registro</button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
