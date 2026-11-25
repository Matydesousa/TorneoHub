<?php

namespace App\Models;

use Database\Factories\PublicationMediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationMedia extends Model
{
    /** @use HasFactory<PublicationMediaFactory> */
    use HasFactory;

    protected $fillable = [
        'publication_id',
        'path',
        'type',
        'size_bytes',
        'description',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'position' => 'integer',
        ];
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }
}
