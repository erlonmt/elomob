<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TripSearchController extends Controller
{
    public function create(): Response
    {
        return response()->view('resultados', ['viagens' => []], headers: [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function search(Request $request): Response
    {
        $input = $request->validate([
            'origem' => ['required', 'string', 'max:255'],
            'destino' => ['required', 'string', 'max:255'],
            'data' => ['required', 'date_format:Y-m-d'],
        ]);
        $origem = $input['origem'];
        $destino = $input['destino'];
        $data = $input['data'];

        // 2. Aqui você chamaria o algoritmo do Erlon (Back-end)
        // Simulando a resposta do Back-end com base na pesquisa:
        $viagens = [
            [
                'tipo' => 'Trajeto Mais Rápido',
                'classe' => 'fastest',
                'cor' => '#2563eb',
                'tempo' => '25 min',
                'transporte' => 'Metro + Autocarro',
                'preco' => '4,50',
            ],
            [
                'tipo' => 'Opção Mais Económica',
                'classe' => 'cheapest',
                'cor' => '#10b981',
                'tempo' => '40 min',
                'transporte' => 'Autocarro',
                'preco' => '3,20',
            ],
            [
                'tipo' => 'Opção Sustentável',
                'classe' => 'sustainable',
                'cor' => '#8b5cf6',
                'tempo' => '30 min',
                'transporte' => 'Bicicleta',
                'preco' => '0,00',
            ]
        ];

        // 3. Devolve os dados processados para a View (Front-end)
        return response()->view('resultados', compact('viagens', 'origem', 'destino', 'data'), headers: [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
