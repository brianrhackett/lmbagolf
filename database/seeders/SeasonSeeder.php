<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\Season;
use App\Models\Team;
use Illuminate\Database\Seeder;

class SeasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $season = Season::firstOrCreate(
            ['year' => 2026],
            [
                'course_name' => 'Rolling Acres',
                'active' => true,
            ]
        );

        for ($i = 1; $i <= 6; $i++) {
            Team::firstOrCreate([
                'season_id' => $season->id,
                'number' => $i,
            ]);
        }
    }
}
