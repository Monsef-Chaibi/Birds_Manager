<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Database\Factories\BreedingPairFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BreedingPair extends Model
{
    use BelongsToCurrentUser;

    /** @use HasFactory<BreedingPairFactory> */
    use HasFactory;

    protected $fillable = ['cage_id', 'male_bird_id', 'female_bird_id', 'started_at', 'ended_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function cage(): BelongsTo
    {
        return $this->belongsTo(Cage::class);
    }

    public function maleBird(): BelongsTo
    {
        return $this->belongsTo(Bird::class, 'male_bird_id');
    }

    public function femaleBird(): BelongsTo
    {
        return $this->belongsTo(Bird::class, 'female_bird_id');
    }
}
