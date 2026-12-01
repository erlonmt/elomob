@extends('layouts.site')

@section('title', 'Detalhes da viagem')

@section('content')
    <main style="width: min(90%, 850px); margin: 48px auto;">
        <p><a href="{{ route('resultados') }}">Nova busca</a></p>
        <h1>{{ $itinerary->tripSearch->origin->name }} → {{ $itinerary->tripSearch->destination->name }}</h1>
        <p>
            {{ $itinerary->criterion->label() }} · {{ $itinerary->total_minutes }} min ·
            R$ {{ number_format($itinerary->total_cost_cents / 100, 2, ',', '.') }}
        </p>

        <h2>Etapas do trajeto</h2>
        <ol style="padding-left: 1.5rem;">
            @foreach ($itinerary->steps as $step)
                @php($connection = $step->connection)
                <li style="margin-bottom: 16px;">
                    <strong>{{ $connection->transportMode->name }}{{ $connection->line ? ' · '.$connection->line->name : '' }}</strong>
                    <div>{{ $connection->fromStop->name }} → {{ $connection->toStop->name }} · {{ $step->minutes }} min</div>
                    @if ($step->wait_minutes || $step->transfer_minutes)
                        <small>Espera: {{ $step->wait_minutes }} min · Integração: {{ $step->transfer_minutes }} min</small>
                    @endif
                </li>
            @endforeach
        </ol>
    </main>
@endsection