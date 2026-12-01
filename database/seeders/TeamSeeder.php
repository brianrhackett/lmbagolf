<?php

namespace Database\Seeders;

use App\Models\Season;
use App\Models\Team;
use Illuminate\Database\Seeder;

class TeamSeeder extends Seeder
{
    public function run(): void
    {
        $season = Season::where('year', 2026)->firstOrFail();

        for ($number = 1; $number <= 6; $number++) {
            Team::firstOrCreate([
                'season_id' => $season->id,
                'number' => $number,
            ]);
        }
    }
}