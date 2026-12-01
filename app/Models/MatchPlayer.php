<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchPlayer extends Model
{
    protected $fillable = [
        'match_id',
        'player_id',
        'position',
        'score',
        'handicap',
        'absent',
        'stroke_points',
        'match_points',
        'total_points',
        'ball_earned',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'handicap' => 'integer',
            'absent' => 'boolean',
            'stroke_points' => 'integer',
            'match_points' => 'integer',
            'total_points' => 'integer',
            'ball_earned' => 'boolean',
        ];
    }

    public function leagueMatch(): BelongsTo
    {
        return $this->belongsTo(LeagueMatch::class, 'match_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
