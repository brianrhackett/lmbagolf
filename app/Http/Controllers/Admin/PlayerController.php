<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PlayerController extends Controller
{
    public function index(): Response
    {
        $season = Season::where('active', true)->firstOrFail();

        $players = DB::table('season_players as sp')
            ->join('players as p', 'p.id', '=', 'sp.player_id')
            ->join('teams as t', 't.id', '=', 'sp.team_id')
            ->where('sp.season_id', $season->id)
            ->select(
                'sp.id as assignment_id',
                'p.id',
                'p.first_name',
                'p.last_name',
                'sp.team_id',
                'sp.position',
                'sp.start_week',
                'sp.end_week',
                'sp.previous_season_average',
                't.number as team_number'
            )
            ->orderBy('t.number')
            ->orderBy('sp.position')
            ->orderBy('sp.start_week')
            ->get();

        $teams = DB::table('teams')
            ->where('season_id', $season->id)
            ->orderBy('number')
            ->get(['id', 'number']);

        $availablePlayers = DB::table('players')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name']);

        return Inertia::render('admin/Players', [
            'season' => $season,
            'players' => $players,
            'teams' => $teams,
            'availablePlayers' => $availablePlayers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $season = Season::where('active', true)->firstOrFail();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'team_id' => [
                'required',
                Rule::exists('teams', 'id')
                    ->where('season_id', $season->id),
            ],
            'position' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
            'previous_season_average' => [
                'nullable',
                'numeric',
                'between:0,999.99',
            ],
        ]);

        $this->ensurePositionAvailable(
            $validated['team_id'],
            $validated['position']
        );

        DB::transaction(function () use ($validated, $season) {
            $playerId = DB::table('players')->insertGetId([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
            ]);

            DB::table('season_players')->insert([
                'season_id' => $season->id,
                'player_id' => $playerId,
                'team_id' => $validated['team_id'],
                'position' => $validated['position'],
                'previous_season_average' =>
                    $validated['previous_season_average'] ?? null,
            ]);
        });

        return back()->with('success', 'Player added successfully.');
    }

    public function update(Request $request, int $player): RedirectResponse
    {
        $season = Season::where('active', true)->firstOrFail();

        $roster = DB::table('season_players')
            ->where('season_id', $season->id)
            ->where('player_id', $player)
            ->whereNull('end_week')
            ->first();

        abort_unless($roster, 404);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'team_id' => [
                'required',
                Rule::exists('teams', 'id')
                    ->where('season_id', $season->id),
            ],
            'position' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
            'previous_season_average' => [
                'nullable',
                'numeric',
                'between:0,999.99',
            ],
        ]);

        if (
            (int) $validated['team_id'] !== (int) $roster->team_id ||
            $validated['position'] !== $roster->position
        ) {
            throw ValidationException::withMessages([
                'team_id' => 'Use the replacement workflow to change roster assignments.',
            ]);
        }

        DB::transaction(function () use ($player, $season, $validated) {
            DB::table('players')
                ->where('id', $player)
                ->update([
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                ]);

            DB::table('season_players')
                ->where('season_id', $season->id)
                ->where('player_id', $player)
                ->update([
                    'team_id' => $validated['team_id'],
                    'position' => $validated['position'],
                    'previous_season_average' =>
                        $validated['previous_season_average'] ?? null,
                ]);
        });

        return back()->with('success', 'Player updated successfully.');
    }

    private function ensurePositionAvailable(
        int $teamId,
        string $position,
        ?int $exceptPlayerId = null
    ): void {
        $query = DB::table('season_players')
            ->where('team_id', $teamId)
            ->where('position', $position);

        if ($exceptPlayerId !== null) {
            $query->where('player_id', '!=', $exceptPlayerId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'position' => 'This position is already assigned on that team.',
            ]);
        }
    }

    public function replace(Request $request, int $assignment): RedirectResponse
    {
        $season = Season::where('active', true)->firstOrFail();

        $validated = $request->validate([
            'effective_week' => ['required', 'integer', 'between:1,20'],
            'replacement_type' => ['required', Rule::in(['new', 'existing'])],
            'existing_player_id' => [
                'nullable',
                'required_if:replacement_type,existing',
                Rule::exists('players', 'id'),
            ],
            'first_name' => [
                'nullable',
                'required_if:replacement_type,new',
                'string',
                'max:255',
            ],
            'last_name' => [
                'nullable',
                'required_if:replacement_type,new',
                'string',
                'max:255',
            ],
            'previous_season_average' => [
                'nullable',
                'numeric',
                'between:0,999.99',
            ],
        ]);

        DB::transaction(function () use ($season, $assignment, $validated) {
            $week = (int) $validated['effective_week'];

            $roster = DB::table('season_players')
                ->where('id', $assignment)
                ->where('season_id', $season->id)
                ->lockForUpdate()
                ->first();

            abort_unless($roster, 404);

            if (
                $week <= $roster->start_week ||
                ($roster->end_week !== null && $week > $roster->end_week)
            ) {
                throw ValidationException::withMessages([
                    'effective_week' => 'Choose a week within the golfer’s assignment, after their starting week.',
                ]);
            }

            // Prevent replacing a golfer after results have been entered
            // for the affected weeks.
            $hasResults = DB::table('match_players as mp')
                ->join('matches as m', 'm.id', '=', 'mp.match_id')
                ->where('m.season_id', $season->id)
                ->where('mp.player_id', $roster->player_id)
                ->where('m.week', '>=', $week)
                ->where(function ($query) {
                    $query->whereNotNull('mp.score')
                        ->orWhereNotNull('mp.total_points')
                        ->orWhere('mp.absent', true)
                        ->orWhere('mp.ball_earned', true);
                })
                ->exists();

            if ($hasResults) {
                throw ValidationException::withMessages([
                    'effective_week' => 'This golfer already has results from that week onward.',
                ]);
            }

            if ($validated['replacement_type'] === 'existing') {
                $replacementId = (int) $validated['existing_player_id'];

                if ($replacementId === $roster->player_id) {
                    throw ValidationException::withMessages([
                        'existing_player_id' => 'Choose a different golfer.',
                    ]);
                }

                $overlap = DB::table('season_players')
                    ->where('season_id', $season->id)
                    ->where('player_id', $replacementId)
                    ->where('start_week', '<=', $roster->end_week ?? 20)
                    ->where(function ($query) use ($week) {
                        $query->whereNull('end_week')
                            ->orWhere('end_week', '>=', $week);
                    })
                    ->exists();

                if ($overlap) {
                    throw ValidationException::withMessages([
                        'existing_player_id' => 'This golfer already has an overlapping assignment.',
                    ]);
                }
            } else {
                $replacementId = DB::table('players')->insertGetId([
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                ]);
            }

            // Close the original assignment.
            DB::table('season_players')
                ->where('id', $roster->id)
                ->update([
                    'end_week' => $week - 1,
                ]);

            // Create the replacement assignment.
            DB::table('season_players')->insert([
                'season_id' => $season->id,
                'team_id' => $roster->team_id,
                'player_id' => $replacementId,
                'position' => $roster->position,
                'start_week' => $week,
                'end_week' => $roster->end_week,
                'previous_season_average' =>
                    $validated['previous_season_average'] ?? null,
            ]);
        });

        return back()->with('success', 'Player replaced successfully.');
    }


}