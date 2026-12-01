<?php

namespace Database\Seeders;

use App\Models\LeagueMatch;
use App\Models\Season;
use App\Models\Team;
use Illuminate\Database\Seeder;

class MatchSeeder extends Seeder
{
    public function run(): void
    {
        $season = Season::where('year', 2026)->firstOrFail();

        $teams = Team::where('season_id', $season->id)
            ->get()
            ->keyBy('number');

        // Actual 2026 LMBA schedule.
        // Each week contains three team fixtures.
        $schedule = [
            1  => [[1, 2], [3, 4], [5, 6]],
            2  => [[4, 6], [2, 5], [1, 3]],
            3  => [[3, 5], [1, 4], [2, 6]],
            4  => [[2, 4], [3, 6], [1, 5]],
            5  => [[1, 6], [4, 5], [2, 3]],
            6  => [[5, 6], [1, 2], [3, 4]],
            7  => [[1, 3], [4, 6], [2, 5]],
            8  => [[2, 6], [3, 5], [1, 4]],
            9  => [[1, 5], [2, 4], [3, 6]],
            10 => [[2, 3], [1, 6], [4, 5]],
            11 => [[3, 4], [5, 6], [1, 2]],
            12 => [[2, 5], [1, 3], [4, 6]],
            13 => [[1, 4], [2, 6], [3, 5]],
            14 => [[3, 6], [1, 5], [2, 4]],
            15 => [[4, 5], [2, 3], [1, 6]],
            16 => [[1, 2], [3, 4], [5, 6]],
            17 => [[4, 6], [2, 5], [1, 3]],
            18 => [[3, 5], [1, 4], [2, 6]],
            19 => [[2, 4], [3, 6], [1, 5]],
            20 => [[1, 6], [4, 5], [2, 3]],
        ];

        foreach ($schedule as $week => $fixtures) {
            foreach ($fixtures as [$team1, $team2]) {
                LeagueMatch::firstOrCreate(
                    [
                        'season_id' => $season->id,
                        'week' => $week,
                        'team_1_id' => $teams[$team1]->id,
                        'team_2_id' => $teams[$team2]->id,
                    ],
                    [
                        'status' => 'scheduled',
                    ]
                );
            }
        }
    }
}
