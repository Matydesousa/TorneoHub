<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneralStanding extends Model
{
    protected $fillable = [
        'team_id',
        'total_points',
        'discipline_breakdown',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'total_points' => 'integer',
            'discipline_breakdown' => 'array',
            'position' => 'integer',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function pointsForDiscipline(int $disciplineId): int
    {
        $breakdown = is_array($this->discipline_breakdown) ? $this->discipline_breakdown : [];

        return (int) ($breakdown[$disciplineId]['points'] ?? 0);
    }
}
