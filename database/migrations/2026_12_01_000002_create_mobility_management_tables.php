<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_mobility_manager')->default(false);
        });

        Schema::create('mobility_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->string('neighborhood', 100);
            $table->date('service_date')->index();
            $table->unsignedTinyInteger('hour');
            $table->unsignedInteger('boardings');
            $table->unsignedInteger('peak_load');
            $table->unsignedInteger('vehicle_capacity');
            $table->unsignedInteger('trips_operated');
            $table->unsignedInteger('trips_target');
            $table->timestamps();
            $table->unique(['line_id', 'neighborhood', 'service_date', 'hour'], 'mobility_observation_slot');
        });

        Schema::create('mobility_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stop_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('reported_on');
            $table->string('kind', 16);
            $table->string('category', 32)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'reported_on', 'kind']);
            $table->index(['reported_on', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobility_feedback');
        Schema::dropIfExists('mobility_observations');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_mobility_manager'));
    }
};
