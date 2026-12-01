<?php

namespace Database\Seeders;

use App\Models\LeagueMatch;
use App\Models\MatchGroup;
use App\Models\Season;
use App\Models\Team;
use Illuminate\Database\Seeder;

class MatchGroupSeeder extends Seeder
{
    public function run(): void
    {
        $season = Season::where('year', 2026)->firstOrFail();

        $teams = Team::where('season_id', $season->id)
            ->get()
            ->keyBy('number');

        // Team fixtures in the order they appear on the schedule.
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

        // Actual foursome arrangements from the spreadsheet.
        // The order of the letters is preserved.
        $groups = [
            1  => ['AB', 'CD'],
            2  => ['AC', 'BD'],
            3  => ['AD', 'BC'],
            4  => ['BA', 'DC'],
            5  => ['CA', 'DB'],
            6  => ['DA', 'CB'],
            7  => ['CD', 'AB'],
            8  => ['BD', 'AC'],
            9  => ['BC', 'AD'],
            10 => ['DC', 'AB'],
            11 => ['DB', 'CA'],
            12 => ['CB', 'DA'],
            13 => ['AB', 'CD'],
            14 => ['AC', 'BD'],
            15 => ['AD', 'BC'],
            16 => ['BA', 'DC'],
            17 => ['CA', 'DB'],
            18 => ['DA', 'CB'],
            19 => ['CD', 'AB'],
            20 => ['BD', 'AC'],
        ];

        foreach ($schedule as $week => $fixtures) {
            $teeOrder = 1;

            foreach ($fixtures as [$team1, $team2]) {
                $match = LeagueMatch::where('season_id', $season->id)
                    ->where('week', $week)
                    ->where('team_1_id', $teams[$team1]->id)
                    ->where('team_2_id', $teams[$team2]->id)
                    ->firstOrFail();

                foreach ($groups[$week] as $positions) {
                    MatchGroup::updateOrCreate(
                        [
                            'match_id' => $match->id,
                            'positions' => $positions,
                        ],
                        [
                            'tee_order' => $teeOrder,
                        ]
                    );

                    $teeOrder++;
                }
            }
        }
    }
}
