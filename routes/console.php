<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Apaga buscas sem conta com mais de uma semana (TripSearch::prunable).
Schedule::command('model:prune')->daily();

Artisan::command('mobility:manager {email} {--revoke}', function (): int {
    $user = User::where('email', $this->argument('email'))->first();

    if (! $user) {
        $this->error('Conta não encontrada.');

        return 1;
    }

    $user->is_mobility_manager = ! $this->option('revoke');
    $user->save();
    $this->info($user->is_mobility_manager ? 'Acesso de gestor concedido.' : 'Acesso de gestor revogado.');

    return 0;
})->purpose('Concede ou revoga o acesso ao painel de mobilidade');
