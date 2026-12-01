<?php

namespace App\Http\Controllers;

use App\Models\Season;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

use App\Models\Player;

class PlayersController extends Controller
{
    public function index(): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $players = DB::table('season_players as sp')
            ->join('players as p', 'p.id', '=', 'sp.player_id')
            ->join('teams as t', 't.id', '=', 'sp.team_id')
            ->leftJoin('match_players as mp', 'mp.player_id', '=', 'p.id')
            ->leftJoin('matches as m', function ($join) use ($season) {
                $join->on('m.id', '=', 'mp.match_id')
                    ->where('m.season_id', '=', $season->id)
                    ->where('m.status', '=', 'completed');
            })
            ->where('sp.season_id', $season->id)
            ->groupBy(
                'p.id',
                'p.first_name',
                'p.last_name',
                't.number',
                'sp.position'
            )
            ->select(
                'p.id',
                'p.first_name',
                'p.last_name',
                't.number as team_number',
                'sp.position',
                DB::raw('COUNT(CASE WHEN m.id IS NOT NULL AND mp.absent = false AND mp.score IS NOT NULL THEN 1 END) as rounds_played'),
                DB::raw('ROUND(AVG(CASE WHEN m.id IS NOT NULL AND mp.absent = false THEN mp.score END), 2) as average'),
                DB::raw('COALESCE(SUM(CASE WHEN m.id IS NOT NULL THEN mp.total_points ELSE 0 END), 0) as total_points'),
                DB::raw('COUNT(CASE WHEN m.id IS NOT NULL AND mp.ball_earned = true THEN 1 END) as balls')
            )
            ->orderBy('t.number')
            ->orderBy('sp.position')
            ->get();

        return Inertia::render('Players', [
            'season' => $season,
            'players' => $players,
        ]);
    }

        
    public function show(Player $player): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $roster = DB::table('season_players as sp')
            ->join('teams as t', 't.id', '=', 'sp.team_id')
            ->where('sp.season_id', $season->id)
            ->where('sp.player_id', $player->id)
            ->select(
                't.number as team_number',
                'sp.position',
                'sp.previous_season_average'
            )
            ->first();

        abort_unless($roster, 404);

        $rounds = DB::table('match_players as mp')
            ->join('matches as m', 'm.id', '=', 'mp.match_id')
            ->join('teams as t1', 't1.id', '=', 'm.team_1_id')
            ->join('teams as t2', 't2.id', '=', 'm.team_2_id')
            ->where('mp.player_id', $player->id)
            ->where('m.season_id', $season->id)
            ->where('m.status', 'completed')
            ->orderBy('m.week')
            ->select(
                'm.week',
                'mp.score',
                'mp.handicap',
                'mp.absent',
                'mp.total_points',
                'mp.ball_earned',
                't1.number as team_1_number',
                't2.number as team_2_number'
            )
            ->get()
            ->map(function ($round) use ($roster) {
                return [
                    'week' => $round->week,
                    'score' => $round->score,
                    'handicap' => $round->handicap,
                    'absent' => (bool) $round->absent,
                    'points' => $round->total_points,
                    'ball_earned' => (bool) $round->ball_earned,
                    'opponent_team' => $round->team_1_number
                        == $roster->team_number
                        ? $round->team_2_number
                        : $round->team_1_number,
                ];
            });

        $played = $rounds->filter(
            fn ($round) => !$round['absent'] && $round['score'] !== null
        );

        $stats = [
            'rounds_played' => $played->count(),
            'average' => $played->isNotEmpty()
                ? round($played->avg('score'), 2)
                : null,
            'low_round' => $played->isNotEmpty()
                ? $played->min('score')
                : null,
            'total_points' => $rounds->sum('points'),
            'balls' => $rounds->where('ball_earned', true)->count(),
        ];

        return Inertia::render('PlayerShow', [
            'season' => $season,
            'player' => [
                'id' => $player->id,
                'name' => "{$player->first_name} {$player->last_name}",
                'team_number' => $roster->team_number,
                'position' => $roster->position,
                'previous_average' => $roster->previous_season_average,
            ],
            'stats' => $stats,
            'rounds' => $rounds,
        ]);
    }

}
