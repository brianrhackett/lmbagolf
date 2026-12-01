<?php

namespace App\Http\Controllers;

use App\Models\Season;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $completedWeeks = DB::table('matches')
            ->where('season_id', $season->id)
            ->whereNotNull('week')
            ->select('week')
            ->groupBy('week')
            ->havingRaw(
                "COUNT(*) = COUNT(*) FILTER (WHERE status = 'completed')"
            )
            ->get()
            ->count();

        $latestWeek = DB::table('matches')
            ->where('season_id', $season->id)
            ->where('status', 'completed')
            ->max('week') ?? 0;

        $currentHalf = $latestWeek >= 10 ? 'second' : 'first';

        $startWeek = $currentHalf === 'first' ? 1 : 11;
        $endWeek = $currentHalf === 'first' ? 10 : 20;

        $standings = DB::table('teams as t')
            ->join('season_players as sp', 'sp.team_id', '=', 't.id')
            ->leftJoin('match_players as mp', 'mp.player_id', '=', 'sp.player_id')
            ->leftJoin('matches as m', function ($join) use ($season) {
                $join->on('m.id', '=', 'mp.match_id')
                    ->where('m.season_id', '=', $season->id)
                    ->where('m.status', '=', 'completed');
            })
            ->where('t.season_id', $season->id)
            ->groupBy('t.id', 't.number')
            ->select(
                't.number',
                DB::raw('COALESCE(SUM(CASE WHEN m.week BETWEEN 1 AND 10 THEN mp.total_points ELSE 0 END), 0) as first_half_points'),
                DB::raw('COALESCE(SUM(CASE WHEN m.week BETWEEN 11 AND 20 THEN mp.total_points ELSE 0 END), 0) as second_half_points')
            )
            ->get();

        $firstHalfLeader = $standings
            ->sortByDesc('first_half_points')
            ->first();

        $secondHalfLeader = $standings
            ->sortByDesc('second_half_points')
            ->first();

        $standings = $standings
            ->map(function ($team) use ($currentHalf) {
                return [
                    'number' => $team->number,
                    'points' => $currentHalf === 'first'
                        ? $team->first_half_points
                        : $team->second_half_points,
                ];
            })
            ->sortByDesc('points')
            ->values();

        $latestResults = collect();

        if ($latestWeek !== null) {
            $latestResults = DB::table('matches as m')
                ->join('teams as t1', 't1.id', '=', 'm.team_1_id')
                ->join('teams as t2', 't2.id', '=', 'm.team_2_id')
                ->where('m.season_id', $season->id)
                ->where('m.week', $latestWeek)
                ->select(
                    'm.id',
                    'm.status',
                    't1.number as team_1_number',
                    't2.number as team_2_number',
                    DB::raw('(
                        SELECT COALESCE(SUM(mp.total_points), 0)
                        FROM match_players mp
                        JOIN season_players sp ON sp.player_id = mp.player_id
                        WHERE mp.match_id = m.id
                          AND sp.season_id = m.season_id
                          AND sp.team_id = m.team_1_id
                    ) as team_1_points'),
                    DB::raw('(
                        SELECT COALESCE(SUM(mp.total_points), 0)
                        FROM match_players mp
                        JOIN season_players sp ON sp.player_id = mp.player_id
                        WHERE mp.match_id = m.id
                          AND sp.season_id = m.season_id
                          AND sp.team_id = m.team_2_id
                    ) as team_2_points')
                )
                ->orderBy('t1.number')
                ->get();
        }

        $upcomingWeek = DB::table('matches')
            ->where('season_id', $season->id)
            ->where('status', 'scheduled')
            ->min('week');

        $upcomingMatches = collect();

        if ($upcomingWeek !== null) {
            $upcomingMatches = DB::table('matches as m')
                ->join('teams as t1', 't1.id', '=', 'm.team_1_id')
                ->join('teams as t2', 't2.id', '=', 'm.team_2_id')
                ->where('m.season_id', $season->id)
                ->where('m.week', $upcomingWeek)
                ->select(
                    'm.id',
                    'm.status',
                    't1.number as team_1_number',
                    't2.number as team_2_number'
                )
                ->orderBy('t1.number')
                ->get();
        }

        return Inertia::render('Home', [
            'season' => $season,
            'completedWeeks' => $completedWeeks,
            'totalWeeks' => 20,
            'latestWeek' => $latestWeek,
            'firstHalfLeader' => $firstHalfLeader,
            'secondHalfLeader' => $secondHalfLeader,
            'latestResults' => $latestResults,
            'standings' => $standings,
            'upcomingWeek' => $upcomingWeek,
            'upcomingMatches' => $upcomingMatches,
            'currentHalf' => $currentHalf,
        ]);
    }
}