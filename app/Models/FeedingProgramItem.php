<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedingProgramItem extends Model
{
    use BelongsToCurrentUser;

    protected $fillable = ['feeding_program_id', 'food_id', 'food_name', 'day_of_week', 'quantity', 'instructions', 'sort_order'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(FeedingProgram::class, 'feeding_program_id');
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
