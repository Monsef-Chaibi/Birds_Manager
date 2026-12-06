<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    use BelongsToCurrentUser;

    protected $fillable = ['title', 'description', 'recorded_at', 'category', 'bird_id', 'cage_id', 'photo_path'];

    protected $casts = ['recorded_at' => 'datetime'];

    public function bird(): BelongsTo
    {
        return $this->belongsTo(Bird::class);
    }

    public function cage(): BelongsTo
    {
        return $this->belongsTo(Cage::class);
    }
}
