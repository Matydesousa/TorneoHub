<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimedRecord extends Model
{
    protected $fillable = [
        'discipline_id',
        'team_id',
        'scheduled_at',
        'raw_time_seconds',
        'penalty_seconds',
        'official_time_seconds',
        'rank_position',
        'notes',
        'is_confirmed',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'raw_time_seconds' => 'integer',
            'penalty_seconds' => 'integer',
            'official_time_seconds' => 'integer',
            'rank_position' => 'integer',
            'is_confirmed' => 'boolean',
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

    public function formattedRawTime(): string
    {
        return $this->formatSeconds($this->raw_time_seconds);
    }

    public function formattedPenaltyTime(): string
    {
        return $this->formatSeconds($this->penalty_seconds);
    }

    public function formattedOfficialTime(): string
    {
        return $this->formatSeconds($this->official_time_seconds);
    }

    public function rawHours(): int
    {
        return intdiv((int) ($this->raw_time_seconds ?? 0), 3600);
    }

    public function rawMinutes(): int
    {
        return intdiv((int) ($this->raw_time_seconds ?? 0) % 3600, 60);
    }

    public function rawSeconds(): int
    {
        return (int) ($this->raw_time_seconds ?? 0) % 60;
    }

    public function penaltyHours(): int
    {
        return intdiv((int) ($this->penalty_seconds ?? 0), 3600);
    }

    public function penaltyMinutes(): int
    {
        return intdiv((int) ($this->penalty_seconds ?? 0) % 3600, 60);
    }

    public function penaltySeconds(): int
    {
        return (int) ($this->penalty_seconds ?? 0) % 60;
    }

    private function formatSeconds(?int $seconds): string
    {
        if ($seconds === null) {
            return '--:--:--';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }
}
