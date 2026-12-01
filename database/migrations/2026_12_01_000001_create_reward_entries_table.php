<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('points');
            $table->string('description');
            $table->date('travel_date')->nullable();
            $table->string('offer_key')->nullable();
            $table->string('coupon_code')->nullable()->unique();
            $table->timestamps();
            $table->unique(['user_id', 'travel_date']);
            $table->unique(['user_id', 'offer_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_entries');
    }
};
