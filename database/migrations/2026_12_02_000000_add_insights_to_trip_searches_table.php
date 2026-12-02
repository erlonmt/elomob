<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Avisos calculados junto com a busca: paradas alagadas evitadas, melhor hora
 * para sair e linhas perto de encerrar o serviço.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trip_searches', function (Blueprint $table) {
            $table->json('insights')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('trip_searches', function (Blueprint $table) {
            $table->dropColumn('insights');
        });
    }
};
