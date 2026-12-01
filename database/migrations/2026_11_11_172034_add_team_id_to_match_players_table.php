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
        Schema::table('match_players', function (Blueprint $table) {
            $table->foreignId('team_id')
                ->nullable()
                ->constrained('teams')
                ->restrictOnDelete();
        });

        DB::statement("
            UPDATE match_players AS mp
            SET team_id = sp.team_id
            FROM matches AS m
            JOIN season_players AS sp
                ON sp.season_id = m.season_id
            WHERE mp.match_id = m.id
            AND mp.player_id = sp.player_id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('match_players', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
        });
    }
};
