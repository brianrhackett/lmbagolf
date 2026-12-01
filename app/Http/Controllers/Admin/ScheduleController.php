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

class ScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $weeks = DB::table('matches')
            ->where('season_id', $season->id)
            ->distinct()
            ->orderBy('week')
            ->pluck('week');

        $week = (int) $request->query('week', $weeks->first());

        abort_unless($weeks->contains($week), 404);

        $groups = DB::table('match_groups as mg')
            ->join('matches as m', 'm.id', '=', 'mg.match_id')
            ->join('teams as t1', 't1.id', '=', 'm.team_1_id')
            ->join('teams as t2', 't2.id', '=', 'm.team_2_id')
            ->where('m.season_id', $season->id)
            ->where('m.week', $week)
            ->orderBy('mg.tee_order')
            ->select(
                'mg.id',
                'mg.tee_order',
                'mg.positions',
                'm.id as match_id',
                'm.status',
                'm.scheduled_at',
                't1.number as team_1',
                't2.number as team_2'
            )
            ->get();

        $teams = DB::table('teams')
            ->where('season_id', $season->id)
            ->orderBy('number')
            ->get(['id', 'number']);

        $matches = DB::table('matches')
            ->where('season_id', $season->id)
            ->where('week', $week)
            ->orderBy('id')
            ->get([
                'id',
                'team_1_id',
                'team_2_id',
                'status',
            ]);

        return Inertia::render('admin/Schedule', [
            'season' => $season,
            'weeks' => $weeks,
            'selectedWeek' => $week,
            'groups' => $groups,
            'teams' => $teams,
            'matches' => $matches,
        ]);
    }

    public function updateOrder(Request $request): RedirectResponse
    {
        $season = Season::where('active', true)->firstOrFail();

        $validated = $request->validate([
            'week' => ['required', 'integer'],
            'group_ids' => ['required', 'array', 'size:6'],
            'group_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $week = (int) $validated['week'];

        $matches = DB::table('matches')
            ->where('season_id', $season->id)
            ->where('week', $week)
            ->get();

        if ($matches->count() !== 3) {
            throw ValidationException::withMessages([
                'group_ids' => 'Expected three matches for this week.',
            ]);
        }

        $groups = DB::table('match_groups')
            ->whereIn('match_id', $matches->pluck('id'))
            ->pluck('id')
            ->sort()
            ->values()
            ->all();

        $submitted = collect($validated['group_ids'])
            ->sort()
            ->values()
            ->all();

        if ($groups !== $submitted) {
            throw ValidationException::withMessages([
                'group_ids' => 'Invalid foursome selection.',
            ]);
        }

        DB::transaction(function () use ($validated) {
            foreach ($validated['group_ids'] as $index => $groupId) {
                DB::table('match_groups')
                    ->where('id', $groupId)
                    ->update([
                        'tee_order' => $index + 1,
                        'updated_at' => now(),
                    ]);
            }
        });

        return back()->with('success', 'Tee order updated.');
    }

    public function updateMatchups(Request $request): RedirectResponse
    {
        $season = Season::where('active', true)->firstOrFail();

        $validated = $request->validate([
            'week' => ['required', 'integer', 'between:1,20'],
            'matchups' => ['required', 'array', 'size:3'],
            'matchups.*.id' => ['required', 'integer', 'distinct'],
            'matchups.*.team_1_id' => ['required', 'integer'],
            'matchups.*.team_2_id' => ['required', 'integer'],
        ]);

        $week = (int) $validated['week'];

        DB::transaction(function () use ($season, $week, $validated) {
            $matches = DB::table('matches')
                ->where('season_id', $season->id)
                ->where('week', $week)
                ->lockForUpdate()
                ->get();

            if ($matches->count() !== 3) {
                throw ValidationException::withMessages([
                    'matchups' => 'Expected three matches for this week.',
                ]);
            }

            $existingIds = $matches->pluck('id')->sort()->values()->all();

            $submittedIds = collect($validated['matchups'])
                ->pluck('id')
                ->sort()
                ->values()
                ->all();

            if ($existingIds !== $submittedIds) {
                throw ValidationException::withMessages([
                    'matchups' => 'Invalid match selection.',
                ]);
            }

            // Only teams belonging to this season are valid.
            $teamIds = DB::table('teams')
                ->where('season_id', $season->id)
                ->pluck('id')
                ->all();

            $selectedTeams = collect($validated['matchups'])
                ->flatMap(fn ($match) => [
                    $match['team_1_id'],
                    $match['team_2_id'],
                ])
                ->all();

            if (
                count($selectedTeams) !== count($teamIds) ||
                count(array_unique($selectedTeams)) !== count($teamIds) ||
                array_diff($selectedTeams, $teamIds) ||
                array_diff($teamIds, $selectedTeams)
            ) {
                throw ValidationException::withMessages([
                    'matchups' => 'Each team must appear exactly once.',
                ]);
            }

            // Block changes when results have already been entered.
            $hasResults = DB::table('match_players')
                ->whereIn('match_id', $existingIds)
                ->where(function ($query) {
                    $query->whereNotNull('score')
                        ->orWhereNotNull('total_points')
                        ->orWhere('absent', true)
                        ->orWhere('ball_earned', true);
                })
                ->exists();

            if ($hasResults || $matches->contains('status', 'completed')) {
                throw ValidationException::withMessages([
                    'matchups' => 'Matchups cannot be changed after results have been entered.',
                ]);
            }

            foreach ($validated['matchups'] as $matchup) {
                DB::table('matches')
                    ->where('id', $matchup['id'])
                    ->update([
                        'team_1_id' => $matchup['team_1_id'],
                        'team_2_id' => $matchup['team_2_id'],
                        'updated_at' => now(),
                    ]);
            }

            // Remove any empty score-entry placeholders belonging
            // to the old matchups. Actual results are protected above.
            DB::table('match_players')
                ->whereIn('match_id', $existingIds)
                ->delete();
        });

        return back()->with('success', 'Matchups updated successfully.');
    }
}