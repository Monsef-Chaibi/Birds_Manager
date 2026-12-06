<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FeedingOccurrence extends Model
{
    use BelongsToCurrentUser;

    protected $fillable = ['feeding_program_id', 'feeding_program_item_id', 'food_id', 'scheduled_for', 'status', 'completed_at', 'notes'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'date', 'completed_at' => 'datetime'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(FeedingProgram::class, 'feeding_program_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(FeedingProgramItem::class, 'feeding_program_item_id');
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    public function birds(): BelongsToMany
    {
        return $this->belongsToMany(Bird::class, 'feeding_occurrence_bird');
    }

    public function cages(): BelongsToMany
    {
        return $this->belongsToMany(Cage::class, 'feeding_occurrence_cage');
    }
}
