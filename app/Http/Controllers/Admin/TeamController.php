<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $teams = DB::table('teams as t')
            ->leftJoin('season_players as sp', function ($join) {
                $join->on('sp.team_id', '=', 't.id')
                    ->whereNull('sp.end_week');
            })
            ->leftJoin('players as p', 'p.id', '=', 'sp.player_id')
            ->where('t.season_id', $season->id)
            ->select(
                't.id',
                't.number',
                'p.id as player_id',
                'p.first_name',
                'p.last_name',
                'sp.position',
                'sp.previous_season_average'
            )
            ->orderBy('t.number')
            ->orderBy('sp.position')
            ->get()
            ->groupBy('id')
            ->map(function ($players) {
                return [
                    'id' => $players->first()->id,
                    'number' => $players->first()->number,
                    'players' => $players
                        ->filter(fn ($player) => $player->player_id !== null)
                        ->map(fn ($player) => [
                            'id' => $player->player_id,
                            'name' => "{$player->first_name} {$player->last_name}",
                            'position' => $player->position,
                            'previous_average' => $player->previous_season_average,
                        ])
                        ->values(),
                ];
            })
            ->values();

        return Inertia::render('admin/Teams', [
            'season' => $season,
            'teams' => $teams,
        ]);
    }
}