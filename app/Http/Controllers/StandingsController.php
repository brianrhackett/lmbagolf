<?php

namespace App\Http\Controllers;

use App\Models\Season;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StandingsController extends Controller
{
    public function index(Request $request): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $half = $request->query('half', 'first');

        if (!in_array($half, ['first', 'second', 'overall'], true)) {
            $half = 'first';
        }

        [$startWeek, $endWeek] = match ($half) {
            'first' => [1, 10],
            'second' => [11, 20],
            'overall' => [1, 20],
        };


        $standings = DB::table('teams')
            ->leftJoin('match_players', 'teams.id', '=', 'match_players.team_id')
            ->leftJoin('matches', function ($join) use ($startWeek, $endWeek) {
                $join->on('matches.id', '=', 'match_players.match_id')
                    ->whereBetween('matches.week', [$startWeek, $endWeek])
                    ->where('matches.status', '=', 'completed');
            })
            ->where('teams.season_id', $season->id)
            ->groupBy('teams.id', 'teams.number')
            ->select(
                'teams.id',
                'teams.number',
                DB::raw('COALESCE(SUM(CASE WHEN matches.id IS NOT NULL THEN match_players.total_points ELSE 0 END), 0) AS points')
            )
            ->orderByDesc('points')
            ->orderBy('teams.number')
            ->get();


        return Inertia::render('Standings', [
            'season' => $season,
            'standings' => $standings,
            'half' => $half,
        ]);
    }
}
