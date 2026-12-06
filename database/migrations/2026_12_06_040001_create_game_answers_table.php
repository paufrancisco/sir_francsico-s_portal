<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
            $table->string('token')->nullable();
            $table->string('fruit');
            $table->string('normalized');
            $table->timestamps();
            $table->unique(['game_round_id', 'token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_answers');
    }
};
