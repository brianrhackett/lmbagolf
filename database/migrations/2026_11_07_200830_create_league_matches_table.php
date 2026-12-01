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
        Schema::create('matches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('season_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('week');

            $table->foreignId('team_1_id')
                ->constrained('teams');

            $table->foreignId('team_2_id')
                ->constrained('teams');

            $table->date('scheduled_at')->nullable();

            $table->string('status')->default('scheduled');

            $table->timestamps();

            $table->index(['season_id', 'week']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
