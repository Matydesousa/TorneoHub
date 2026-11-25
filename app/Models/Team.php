<?php

namespace App\Models;

use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'short_name',
        'code',
        'color',
        'is_locked',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function rosters(): HasMany
    {
        return $this->hasMany(Roster::class);
    }

    public function disciplineStandings(): HasMany
    {
        return $this->hasMany(DisciplineStanding::class);
    }

    public function generalStanding(): HasOne
    {
        return $this->hasOne(GeneralStanding::class);
    }

    public function timedRecords(): HasMany
    {
        return $this->hasMany(TimedRecord::class);
    }
}
