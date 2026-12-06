<?php

namespace App\Models;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Food extends Model
{
    protected $table = 'foods';

    protected $fillable = ['name', 'name_ar', 'category', 'description', 'notes', 'active'];

    protected static function booted(): void
    {
        static::addGlobalScope('available_to_current_user', function (Builder $builder): void {
            $model = $builder->getModel();

            $builder->where(function (Builder $query) use ($model): void {
                $query->where($model->qualifyColumn('is_global'), true)
                    ->orWhere($model->qualifyColumn('user_id'), Auth::id() ?? 0);
            });
        });

        static::creating(function (Food $food): void {
            $userId = Auth::id();

            if ($userId === null) {
                throw new AuthenticationException;
            }

            $food->setAttribute('user_id', $userId);
            $food->setAttribute('is_global', false);
        });
    }

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeedingProgramItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(FeedingOccurrence::class);
    }
}
