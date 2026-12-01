<?php

namespace Database\Seeders;

use App\Models\Player;
use App\Models\Season;
use App\Models\SeasonPlayer;
use App\Models\Team;
use Illuminate\Database\Seeder;

class SeasonPlayerSeeder extends Seeder
{
    public function run(): void
    {
        $season = Season::where('year', 2026)->firstOrFail();

        $rosters = [
            1 => [
                ['Bob', 'Hackett', 'A', 39.55],
                ['Randy', 'Stelter', 'B', 45.75],
                ['John', 'Corbin', 'C', 45.75],
                ['Dan', 'Onufryk', 'D', 52.08],
            ],
            2 => [
                ['Pat', 'Pieri', 'A', 41.15],
                ['Ralph', 'Joy', 'B', 45.06],
                ['Derf', 'Pagani', 'C', 46.22],
                ['Russ', 'Paswell', 'D', 51.45],
            ],
            3 => [
                ['Greg', 'Marazzi', 'A', 42.61],
                ['Steve', 'Gouldsbarry', 'B', 44.36],
                ['Steve', 'Kremer', 'C', 46.68],
                ['Paul', 'Engle', 'D', 50.00],
            ],
            4 => [
                ['Matt', 'Matlak', 'A', 42.63],
                ['Dave', 'Denes', 'B', 44.00],
                ['Lloyd', 'Goehring', 'C', 47.32],
                ['Bill', 'Koehler', 'D', 48.53],
            ],
            5 => [
                ['Jim', 'Yanssens', 'A', 42.89],
                ['Steve', 'Montani', 'B', 43.50],
                ['Randy', 'Vankirk', 'C', 45.50],
                ['Zack', 'Yanssens-Ream', 'D', 48.29],
            ],
            6 => [
                ['Spanky', 'Miller', 'A', 43.25],
                ['Alan', 'Fusetti', 'B', 43.42],
                ['Brandon', 'Yanssens', 'C', 45.11],
                ['Bill', 'Yanssens', 'D', 47.50],
            ]
        ];

        foreach ($rosters as $teamNumber => $golfers) {
            $team = Team::where('season_id', $season->id)
                ->where('number', $teamNumber)
                ->firstOrFail();

            foreach ($golfers as [$firstName, $lastName, $position, $previousAverage]) {
                $player = Player::where('first_name', $firstName)
                    ->where('last_name', $lastName)
                    ->firstOrFail();

                SeasonPlayer::updateOrCreate(
                    [
                        'season_id' => $season->id,
                        'player_id' => $player->id,
                    ],
                    [
                        'team_id' => $team->id,
                        'position' => $position,
                        'previous_season_average' => $previousAverage,
                    ]
                );
            }
        }
    }
}