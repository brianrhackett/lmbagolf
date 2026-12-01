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

class SeasonController extends Controller
{
    public function index(): Response
    {
        $seasons = Season::query()
            ->withCount(['teams', 'matches'])
            ->orderByDesc('year')
            ->get([
                'id',
                'year',
                'course_name',
                'start_date',
                'end_date',
                'active',
            ]);

        return Inertia::render('admin/Seasons', [
            'seasons' => $seasons,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => [
                'required',
                'integer',
                'between:2000,2100',
                Rule::unique('seasons', 'year'),
            ],
            'course_name' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        Season::create([
            'year' => $validated['year'],
            'course_name' => $validated['course_name'],
            'active' => false,
        ]);

        return redirect()
            ->route('admin.seasons.index')
            ->with('success', 'Season created successfully.');
    }

    public function activate(Season $season): RedirectResponse
    {
        DB::transaction(function () use ($season) {
            // Serialize activation requests.
            DB::table('seasons')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            Season::query()->update([
                'active' => false,
            ]);

            $season->update([
                'active' => true,
            ]);
        });

        $teamCount = DB::table('teams')
            ->where('season_id', $season->id)
            ->count();

        $matchCount = DB::table('matches')
            ->where('season_id', $season->id)
            ->count();

        $groupCount = DB::table('match_groups as mg')
            ->join('matches as m', 'm.id', '=', 'mg.match_id')
            ->where('m.season_id', $season->id)
            ->count();

        if ($teamCount !== 6 || $matchCount !== 60 || $groupCount !== 120) {
            throw ValidationException::withMessages([
                'season' => 'This season must have 6 teams, 60 matches, and 120 foursomes before activation.',
            ]);
        }

        return back()->with(
            'success',
            "{$season->year} is now the active season."
        );
    }

    public function setup(Season $season): Response
    {
        $previousSeason = Season::query()
            ->where('year', '<', $season->year)
            ->orderByDesc('year')
            ->first();

        $players = DB::table('players')
            ->select(
                'players.id',
                'players.first_name',
                'players.last_name'
            )
            ->orderBy('players.last_name')
            ->orderBy('players.first_name')
            ->get();

        $averages = collect();

        if ($previousSeason) {
            $averages = DB::table('match_players as mp')
                ->join('matches as m', 'm.id', '=', 'mp.match_id')
                ->where('m.season_id', $previousSeason->id)
                ->where('m.status', 'completed')
                ->where('mp.absent', false)
                ->whereNotNull('mp.score')
                ->groupBy('mp.player_id')
                ->select(
                    'mp.player_id',
                    DB::raw('ROUND(AVG(mp.score)::numeric, 2) AS average')
                )
                ->pluck('average', 'player_id');
        }

        $players = $players->map(function ($player) use ($averages) {
            return [
                'id' => $player->id,
                'first_name' => $player->first_name,
                'last_name' => $player->last_name,
                'average' => isset($averages[$player->id])
                    ? (float) $averages[$player->id]
                    : null,
            ];
        });

        return Inertia::render('admin/SeasonSetup', [
            'season' => $season,
            'previousSeason' => $previousSeason,
            'players' => $players,
        ]);
    }

    public function saveTeams(Request $request, Season $season): RedirectResponse
    {
        $validated = $request->validate([
            'teams' => ['required', 'array', 'size:6'],
            'teams.*.number' => ['required', 'integer', 'between:1,6', 'distinct'],
            'teams.*.players' => ['required', 'array', 'size:4'],
            'teams.*.players.*.id' => ['nullable', 'integer', 'exists:players,id'],
            'teams.*.players.*.first_name' => ['required', 'string', 'max:100'],
            'teams.*.players.*.last_name' => ['required', 'string', 'max:100'],
            'teams.*.players.*.average' => ['required', 'numeric', 'gt:0'],
            'teams.*.players.*.position' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
            'teams.*.players.*.is_new' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($season, $validated) {
            // Do not overwrite teams that have already been created.
            if (
                DB::table('teams')
                    ->where('season_id', $season->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'teams' => 'Teams have already been created for this season.',
                ]);
            }

            $existingPlayerIds = [];
            $newPlayerNames = [];

            foreach ($validated['teams'] as $team) {
                $positions = array_column($team['players'], 'position');
                sort($positions);

                if ($positions !== ['A', 'B', 'C', 'D']) {
                    throw ValidationException::withMessages([
                        'teams' => 'Each team must have one A, B, C, and D golfer.',
                    ]);
                }

                foreach ($team['players'] as $player) {
                    if ($player['is_new']) {
                        if ($player['id'] !== null) {
                            throw ValidationException::withMessages([
                                'teams' => 'New golfers cannot have an existing player ID.',
                            ]);
                        }

                        $name = mb_strtolower(
                            trim($player['first_name']) . '|' .
                            trim($player['last_name'])
                        );

                        if (in_array($name, $newPlayerNames, true)) {
                            throw ValidationException::withMessages([
                                'teams' => 'A new golfer appears more than once.',
                            ]);
                        }

                        $newPlayerNames[] = $name;
                    } else {
                        if ($player['id'] === null) {
                            throw ValidationException::withMessages([
                                'teams' => 'Returning golfers must have a player ID.',
                            ]);
                        }

                        if (in_array($player['id'], $existingPlayerIds, true)) {
                            throw ValidationException::withMessages([
                                'teams' => 'A golfer cannot appear on multiple teams.',
                            ]);
                        }

                        $existingPlayerIds[] = $player['id'];
                    }
                }
            }

            foreach ($validated['teams'] as $team) {
                $teamId = DB::table('teams')->insertGetId([
                    'season_id' => $season->id,
                    'number' => $team['number'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($team['players'] as $player) {
                    if ($player['is_new']) {
                        $playerId = DB::table('players')->insertGetId([
                            'first_name' => trim($player['first_name']),
                            'last_name' => trim($player['last_name']),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $playerId = $player['id'];
                    }

                    DB::table('season_players')->insert([
                        'season_id' => $season->id,
                        'team_id' => $teamId,
                        'player_id' => $playerId,
                        'position' => $player['position'],
                        'previous_season_average' => $player['average'],
                        'start_week' => 1,
                        'end_week' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return redirect()
            ->route('admin.seasons.index')
            ->with('success', "{$season->year} teams have been created.");
    }


    public function generateSchedule(Season $season): RedirectResponse
    {
        $templateSeason = Season::where('year', 2026)->firstOrFail();

        if ($season->id === $templateSeason->id) {
            return back()->withErrors([
                'schedule' => 'Cannot generate a schedule from itself.',
            ]);
        }

        DB::transaction(function () use ($season, $templateSeason) {
            $teams = DB::table('teams')
                ->where('season_id', $season->id)
                ->orderBy('number')
                ->get();

            if (
                $teams->count() !== 6 ||
                $teams->pluck('number')->sort()->values()->all() !== [1, 2, 3, 4, 5, 6]
            ) {
                throw ValidationException::withMessages([
                    'schedule' => 'The season must have six teams before generating a schedule.',
                ]);
            }

            if (
                DB::table('matches')
                    ->where('season_id', $season->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'schedule' => 'This season already has a schedule.',
                ]);
            }

            $teamIds = $teams->pluck('id', 'number');

            $templateMatches = DB::table('matches as m')
                ->join('teams as t1', 't1.id', '=', 'm.team_1_id')
                ->join('teams as t2', 't2.id', '=', 'm.team_2_id')
                ->where('m.season_id', $templateSeason->id)
                ->orderBy('m.week')
                ->orderBy('m.id')
                ->select(
                    'm.id',
                    'm.week',
                    't1.number as team_1_number',
                    't2.number as team_2_number'
                )
                ->get();

            if ($templateMatches->count() !== 60) {
                throw ValidationException::withMessages([
                    'schedule' => 'The 2026 template must contain exactly 60 matches.',
                ]);
            }

            $templateGroups = DB::table('match_groups')
                ->whereIn('match_id', $templateMatches->pluck('id'))
                ->orderBy('tee_order')
                ->get()
                ->groupBy('match_id');

            foreach ($templateMatches as $templateMatch) {
                $newMatchId = DB::table('matches')->insertGetId([
                    'season_id' => $season->id,
                    'week' => $templateMatch->week,
                    'team_1_id' => $teamIds[$templateMatch->team_1_number],
                    'team_2_id' => $teamIds[$templateMatch->team_2_number],
                    'scheduled_at' => null,
                    'status' => 'scheduled',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($templateGroups->get($templateMatch->id, []) as $group) {
                    DB::table('match_groups')->insert([
                        'match_id' => $newMatchId,
                        'tee_order' => $group->tee_order,
                        'positions' => $group->positions,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return back()->with(
            'success',
            "{$season->year} schedule generated successfully."
        );
    }


}