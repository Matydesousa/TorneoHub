<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    protected $fillable = [
        'discipline_id',
        'home_team_id',
        'away_team_id',
        'round',
        'stage',
        'scheduled_at',
        'location',
        'status',
        'is_confirmed',
        'home_score',
        'away_score',
        'sets_score',
        'winner_team_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'is_confirmed' => 'boolean',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'sets_score' => 'array',
            'round' => 'integer',
        ];
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function hasResult(): bool
    {
        if (! $this->isCompleted()) {
            return false;
        }

        if ($this->home_score !== null && $this->away_score !== null) {
            return true;
        }

        return $this->winner_team_id !== null;
    }

    public function winnerTeamId(): ?int
    {
        if (! $this->hasResult()) {
            return null;
        }

        if ($this->winner_team_id) {
            return (int) $this->winner_team_id;
        }

        if ($this->home_score !== null && $this->away_score !== null && $this->home_score !== $this->away_score) {
            return $this->home_score > $this->away_score ? (int) $this->home_team_id : (int) $this->away_team_id;
        }

        return null;
    }

    public function loserTeamId(): ?int
    {
        $winnerId = $this->winnerTeamId();
        if (! $winnerId || ! $this->home_team_id || ! $this->away_team_id) {
            return null;
        }

        return $winnerId === (int) $this->home_team_id ? (int) $this->away_team_id : (int) $this->home_team_id;
    }

    public function stageLabel(): string
    {
        return match ($this->stage) {
            'semifinal' => 'Semifinal',
            'third_place' => '3.º y 4.º puesto',
            'final' => 'Final',
            'tie_break' => 'Desempate',
            default => 'Clasificación · Ronda '.$this->round,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'in_progress' => 'En juego',
            'completed' => 'Finalizado',
            'cancelled' => 'Cancelado',
            default => 'Programado',
        };
    }
}
