<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToCurrentUser
{
    protected static function bootBelongsToCurrentUser(): void
    {
        static::addGlobalScope('current_user', function (Builder $builder): void {
            $builder->where(
                $builder->getModel()->qualifyColumn('user_id'),
                Auth::id() ?? 0,
            );
        });

        static::creating(function (Model $model): void {
            $userId = Auth::id();

            if ($userId === null) {
                throw new AuthenticationException;
            }

            $model->setAttribute('user_id', $userId);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
