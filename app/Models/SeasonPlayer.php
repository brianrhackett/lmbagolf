<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeasonPlayer extends Model
{
    protected $fillable = [
        'season_id',
        'team_id',
        'player_id',
        'position',
        'previous_season_average',
    ];

    protected function casts(): array
    {
        return [
            'previous_season_average' => 'decimal:2',
        ];
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}