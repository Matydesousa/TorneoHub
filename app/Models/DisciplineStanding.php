<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineStanding extends Model
{
    protected $fillable = [
        'discipline_id',
        'team_id',
        'played',
        'won',
        'drawn',
        'lost',
        'points',
        'score_for',
        'score_against',
        'score_diff',
        'position',
        'tournament_points',
    ];

    protected function casts(): array
    {
        return [
            'played' => 'integer',
            'won' => 'integer',
            'drawn' => 'integer',
            'lost' => 'integer',
            'points' => 'integer',
            'score_for' => 'integer',
            'score_against' => 'integer',
            'score_diff' => 'integer',
            'position' => 'integer',
            'tournament_points' => 'integer',
        ];
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
