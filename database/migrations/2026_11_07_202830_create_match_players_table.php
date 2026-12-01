<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('match_players', function (Blueprint $table) {
            $table->id();

            $table->foreignId('match_id')
                ->constrained('matches')
                ->cascadeOnDelete();

            $table->foreignId('player_id')
                ->constrained()
                ->restrictOnDelete();

            $table->char('position', 1);

            $table->unsignedSmallInteger('score')->nullable();
            $table->decimal('average', 4, 2)->nullable();
            $table->unsignedSmallInteger('handicap')->nullable();

            $table->boolean('absent')->default(false);

            $table->unsignedSmallInteger('stroke_points')->nullable();
            $table->unsignedSmallInteger('match_points')->nullable();

            $table->boolean('ball_earned')->default(false);

            $table->timestamps();

            $table->unique(['match_id', 'player_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_players');
    }
};
