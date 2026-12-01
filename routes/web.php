<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\StandingsController;
use App\Http\Controllers\PlayersController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ScoreController;
use App\Http\Controllers\Admin\PlayerController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SeasonController;

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/scores', [ScoreController::class, 'index'])
            ->name('scores.index');
        Route::post('/scores', [ScoreController::class, 'store'])
            ->name('scores.store');

        Route::get('/players', [PlayerController::class, 'index'])
            ->name('players.index');
        Route::post('/players', [PlayerController::class, 'store'])
            ->name('players.store');
        Route::put('/players/{player}', [PlayerController::class, 'update'])
            ->name('players.update');
        Route::post('/players/assignments/{assignment}/replace', [PlayerController::class, 'replace'])
            ->name('players.replace');

        Route::get('/teams', [TeamController::class, 'index'])
            ->name('teams.index');

        Route::get('/schedule', [AdminScheduleController::class, 'index'])
            ->name('schedule.index');
        Route::put('/schedule/order', [AdminScheduleController::class, 'updateOrder'])
            ->name('schedule.order');
        Route::put('/schedule/matchups', [AdminScheduleController::class, 'updateMatchups'])
            ->name('schedule.matchups');

        Route::get('/seasons', [SeasonController::class, 'index'])
            ->name('seasons.index');
        Route::post('/seasons', [SeasonController::class, 'store'])
            ->name('seasons.store');
        Route::put('/seasons/{season}/activate', [SeasonController::class, 'activate'])
            ->name('seasons.activate');
        Route::get('/seasons/{season}/setup', [SeasonController::class, 'setup'])
            ->name('seasons.setup');
        Route::post('/seasons/{season}/teams', [SeasonController::class, 'saveTeams'])
            ->name('seasons.teams.store');
        Route::post('/seasons/{season}/schedule', [SeasonController::class, 'generateSchedule'])
            ->name('seasons.schedule.generate');
    });

Route::redirect('/dashboard', '/admin');

Route::get('/standings', [StandingsController::class, 'index'])
    ->name('standings');

Route::get('/players', [PlayersController::class, 'index'])
    ->name('players');

Route::get('/schedule', [ScheduleController::class, 'index'])
    ->name('schedule');

Route::get('/players/{player}', [PlayersController::class, 'show'])
    ->name('players.show');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
