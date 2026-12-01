<?php

namespace App\Http\Controllers;

use App\Models\LeagueMatch;
use App\Models\Season;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $weeks = LeagueMatch::where('season_id', $season->id)
            ->whereNotNull('week')
            ->distinct()
            ->orderBy('week')
            ->pluck('week')
            ->map(fn ($week) => (int) $week)
            ->values();

        $defaultWeek = LeagueMatch::where('season_id', $season->id)
            ->where('status', 'completed')
            ->max('week') ?? $weeks->first();

        $week = (int) $request->query('week', $defaultWeek);

        if (!$weeks->contains($week)) {
            $week = (int) $defaultWeek;
        }

        $matches = LeagueMatch::where('season_id', $season->id)
            ->where('week', $week)
            ->with([
                'team1',
                'team2',
                'groups',
                'matchPlayers.player',
            ])
            ->get()
            ->sortBy(fn ($match) =>
                $match->groups->min('tee_order') ?? PHP_INT_MAX
            )
            ->values()
            ->map(function ($match) {
                $team1Players = $match->team1->seasonPlayers()
                    ->pluck('player_id');

                $team2Players = $match->team2->seasonPlayers()
                    ->pluck('player_id');

                $pointsFor = function ($playerIds) use ($match) {
                    return $match->matchPlayers
                        ->whereIn('player_id', $playerIds)
                        ->sum('total_points');
                };

                return [
                    'id' => $match->id,
                    'team1' => [
                        'id' => $match->team1->id,
                        'number' => $match->team1->number,
                        'points' => $match->status === 'completed'
                            ? $pointsFor($team1Players)
                            : null,
                    ],
                    'team2' => [
                        'id' => $match->team2->id,
                        'number' => $match->team2->number,
                        'points' => $match->status === 'completed'
                            ? $pointsFor($team2Players)
                            : null,
                    ],
                    'status' => $match->status,
                    'groups' => $match->groups
                        ->sortBy('tee_order')
                        ->map(fn ($group) => [
                            'id' => $group->id,
                            'tee_order' => $group->tee_order,
                            'positions' => $group->positions,
                        ])
                        ->values(),
                ];
            });

        return Inertia::render('Schedule', [
            'season' => $season,
            'weeks' => $weeks,
            'selectedWeek' => $week,
            'matches' => $matches,
        ]);
    }
}
