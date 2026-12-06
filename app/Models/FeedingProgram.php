<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedingProgram extends Model
{
    use BelongsToCurrentUser;

    protected $fillable = ['name', 'recurrence_type', 'interval_number', 'weekdays', 'starts_on', 'ends_on', 'notes', 'status'];

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeedingProgramItem::class)->orderBy('sort_order');
    }

    public function birds(): BelongsToMany
    {
        return $this->belongsToMany(Bird::class, 'feeding_program_bird');
    }

    public function cages(): BelongsToMany
    {
        return $this->belongsToMany(Cage::class, 'feeding_program_cage');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(FeedingOccurrence::class);
    }
}
