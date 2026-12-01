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
        Schema::table('season_players', function (Blueprint $table) {
            $table->unsignedTinyInteger('start_week')->default(1);
            $table->unsignedTinyInteger('end_week')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('season_players', function (Blueprint $table) {
            $table->dropColumn(['start_week', 'end_week']);
        });
    }
};
