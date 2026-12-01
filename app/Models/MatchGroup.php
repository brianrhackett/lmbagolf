<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchGroup extends Model
{
    protected $fillable = [
        'match_id',
        'tee_order',
        'positions',
    ];

    protected function casts(): array
    {
        return [
            'tee_order' => 'integer',
        ];
    }

    public function leagueMatch(): BelongsTo
    {
        return $this->belongsTo(LeagueMatch::class, 'match_id');
    }
}