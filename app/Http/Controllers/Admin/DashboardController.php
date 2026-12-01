<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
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

        $nextWeek = DB::table('matches')
            ->where('season_id', $season->id)
            ->where('status', 'scheduled')
            ->min('week');

        $nextMatches = collect();

        if ($nextWeek !== null) {
            $nextMatches = DB::table('matches as m')
                ->join('teams as t1', 't1.id', '=', 'm.team_1_id')
                ->join('teams as t2', 't2.id', '=', 'm.team_2_id')
                ->where('m.season_id', $season->id)
                ->where('m.week', $nextWeek)
                ->select(
                    'm.id',
                    'm.status',
                    't1.number as team_1_number',
                    't2.number as team_2_number'
                )
                ->orderBy('t1.number')
                ->get();
        }

        return Inertia::render('admin/Dashboard', [
            'season' => $season,
            'completedWeeks' => $completedWeeks,
            'totalWeeks' => 20,
            'nextWeek' => $nextWeek,
            'nextMatches' => $nextMatches,
        ]);
    }
}
