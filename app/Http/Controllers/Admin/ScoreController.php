<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ScoreController extends Controller
{
    public function index(Request $request): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $weeks = DB::table('matches')
            ->where('season_id', $season->id)
            ->distinct()
            ->orderBy('week')
            ->pluck('week')
            ->map(fn ($week) => (int) $week)
            ->values();

        $week = (int) $request->query(
            'week',
            DB::table('matches')
                ->where('season_id', $season->id)
                ->where('status', 'scheduled')
                ->min('week') ?? $weeks->first()
        );

        abort_unless($weeks->contains($week), 404);

        $matches = DB::table('matches')
            ->where('season_id', $season->id)
            ->where('week', $week)
            ->get();

        $matchIds = $matches->pluck('id');

        $groups = DB::table('match_groups as mg')
            ->join('matches as m', 'm.id', '=', 'mg.match_id')
            ->whereIn('mg.match_id', $matchIds)
            ->orderBy('mg.tee_order')
            ->select(
                'mg.id',
                'mg.match_id',
                'mg.tee_order',
                'mg.positions',
                'm.team_1_id',
                'm.team_2_id'
            )
            ->get();

        $rosters = DB::table('season_players as sp')
            ->join('players as p', 'p.id', '=', 'sp.player_id')
            ->join('teams as t', 't.id', '=', 'sp.team_id')
            ->where('sp.start_week', '<=', $week)
            ->where(function ($query) use ($week) {
                $query->whereNull('sp.end_week')
                    ->orWhere('sp.end_week', '>=', $week);
            })
            ->select(
                'sp.player_id',
                'sp.team_id',
                'sp.position',
                'p.first_name',
                'p.last_name',
                't.number as team_number'
            )
            ->get();

        $existing = DB::table('match_players')
            ->whereIn('match_id', $matchIds)
            ->get()
            ->keyBy(fn ($row) => "{$row->match_id}-{$row->player_id}");

        $foursomes = $groups->map(function ($group) use ($rosters, $existing) {
            $positions = str_split($group->positions);

            $players = $rosters
                ->filter(fn ($player) =>
                    in_array($player->team_id, [
                        $group->team_1_id,
                        $group->team_2_id,
                    ]) &&
                    in_array($player->position, $positions)
                )
                ->sortBy([
                    ['position', 'asc'],
                    ['team_number', 'asc'],
                ])
                ->map(function ($player) use ($group, $existing) {
                    $result = $existing->get(
                        "{$group->match_id}-{$player->player_id}"
                    );

                    return [
                        'player_id' => $player->player_id,
                        'name' => "{$player->first_name} {$player->last_name}",
                        'team_number' => $player->team_number,
                        'position' => $player->position,
                        'score' => $result?->score,
                        'total_points' => $result?->total_points,
                        'absent' => (bool) ($result?->absent ?? false),
                        'ball_earned' => (bool) ($result?->ball_earned ?? false),
                    ];
                })
                ->values();

            return [
                'id' => $group->id,
                'match_id' => $group->match_id,
                'tee_order' => $group->tee_order,
                'positions' => $group->positions,
                'players' => $players,
            ];
        });

        return Inertia::render('admin/Scores', [
            'season' => $season,
            'weeks' => $weeks,
            'selectedWeek' => $week,
            'foursomes' => $foursomes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $season = Season::where('active', true)->firstOrFail();

        $validated = $request->validate([
            'week' => ['required', 'integer', 'between:1,20'],
            'players' => ['required', 'array'],
            'players.*.match_id' => ['required', 'integer'],
            'players.*.player_id' => ['required', 'integer'],
            'players.*.position' => ['required', 'in:A,B,C,D'],
            'players.*.score' => ['nullable', 'integer', 'between:1,99'],
            'players.*.total_points' => ['nullable', 'integer', 'between:0,4'],
            'players.*.absent' => ['required', 'boolean'],
            'players.*.ball_earned' => ['required', 'boolean'],
        ]);

        $week = $validated['week'];

        $matches = DB::table('matches')
            ->where('season_id', $season->id)
            ->where('week', $week)
            ->get();

        $matchIds = $matches->pluck('id')->all();

        $validPlayers = DB::table('season_players')
            ->where('season_id', $season->id)
            ->where('start_week', '<=', $week)
            ->where(function ($query) use ($week) {
                $query->whereNull('end_week')
                    ->orWhere('end_week', '>=', $week);
            })
            ->get()
            ->keyBy('player_id');

        DB::transaction(function () use (
            $validated,
            $matches,
            $matchIds,
            $validPlayers
        ) {
            foreach ($validated['players'] as $entry) {
                if (!in_array($entry['match_id'], $matchIds)) {
                    throw ValidationException::withMessages([
                        'players' => 'Invalid match for this week.',
                    ]);
                }

                $roster = $validPlayers->get($entry['player_id']);

                if (!$roster || $roster->position !== $entry['position']) {
                    throw ValidationException::withMessages([
                        'players' => 'Invalid player assignment.',
                    ]);
                }

                $match = $matches->firstWhere('id', $entry['match_id']);

                if (!in_array($roster->team_id, [
                    $match->team_1_id,
                    $match->team_2_id,
                ])) {
                    throw ValidationException::withMessages([
                        'players' => 'Player does not belong to this match.',
                    ]);
                }

                DB::table('match_players')->updateOrInsert(
                    [
                        'match_id' => $entry['match_id'],
                        'player_id' => $entry['player_id'],
                    ],
                    [
                        'position' => $entry['position'],
                        'score' => $entry['absent']
                            ? null
                            : $entry['score'],
                        'total_points' => $entry['total_points'],
                        'absent' => $entry['absent'],
                        'ball_earned' => $entry['ball_earned'],
                        'updated_at' => now(),
                        'team_id' => $roster->team_id,
                    ]
                );
            }

            foreach ($matches as $match) {
                $results = DB::table('match_players')
                    ->where('match_id', $match->id)
                    ->get();

                $complete = $results->count() === 8 &&
                    $results->every(fn ($result) =>
                        ($result->absent || $result->score !== null) &&
                        $result->total_points !== null
                    );

                DB::table('matches')
                    ->where('id', $match->id)
                    ->update([
                        'status' => $complete ? 'completed' : 'scheduled',
                        'updated_at' => now(),
                    ]);
            }
        });

        return redirect()
            ->route('admin.scores.index', ['week' => $week])
            ->with('success', 'Scores saved successfully.');
    }
}
