<?php

namespace Database\Seeders;

use App\Models\LeagueMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use App\Models\SeasonPlayer;
use Illuminate\Database\Seeder;
use RuntimeException;

class MatchPlayerSeeder extends Seeder
{
    public function run(): void
    {
        $season = Season::where('year', 2026)->firstOrFail();

        $path = database_path(
            'seeders/data/match_players_2026.csv'
        );

        $file = fopen($path, 'r');

        if ($file === false) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        try {
            $headers = fgetcsv($file);

            if ($headers === false) {
                throw new RuntimeException('CSV file is empty.');
            }

            while (($row = fgetcsv($file)) !== false) {
                $data = array_combine($headers, $row);

                if ($data === false) {
                    throw new RuntimeException('Invalid CSV row.');
                }

                $week = (int) $data['week'];

                $name = trim($data['player_name']);

                $players = Player::get()->filter(
                    fn ($player) =>
                        $player->first_name . ' ' .
                        $player->last_name === $name
                );

                if ($players->count() !== 1) {
                    throw new RuntimeException(
                        "Expected one player named {$name}."
                    );
                }

                $player = $players->first();

                $roster = SeasonPlayer::where(
                    'season_id',
                    $season->id
                )
                    ->where('player_id', $player->id)
                    ->firstOrFail();

                $match = LeagueMatch::where(
                    'season_id',
                    $season->id
                )
                    ->where('week', $week)
                    ->where(function ($query) use ($roster) {
                        $query->where(
                            'team_1_id',
                            $roster->team_id
                        )->orWhere(
                            'team_2_id',
                            $roster->team_id
                        );
                    })
                    ->firstOrFail();

                $absent = (bool) (int) $data['absent'];

                MatchPlayer::updateOrCreate(
                    [
                        'match_id' => $match->id,
                        'player_id' => $player->id,
                    ],
                    [
                        'position' => $roster->position,
                        'score' => $data['score'] === ''
                            ? null
                            : (int) $data['score'],
                        'absent' => $absent,
                        'total_points' => $data['total_points'] === ''
                            ? null
                            : (int) $data['total_points'],
                        'ball_earned' => (bool) (int)
                            $data['ball_earned'],
                    ]
                );
            }
        } finally {
            fclose($file);
        }

        // Mark matches with all eight results as completed.
        $matches = LeagueMatch::where('season_id', $season->id)
            ->whereBetween('week', [1, 13])
            ->get();

        foreach ($matches as $match) {
            if ($match->matchPlayers()->count() === 8) {
                $match->update([
                    'status' => 'completed',
                ]);
            }
        }
    }
}
