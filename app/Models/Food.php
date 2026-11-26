<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Food extends Model
{
    protected $table = 'foods';

    protected $fillable = ['name', 'name_ar', 'category', 'description', 'notes', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeedingProgramItem::class);
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(FeedingOccurrence::class);
    }
}
