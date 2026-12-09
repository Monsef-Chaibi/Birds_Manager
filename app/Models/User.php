<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'browser_tokens_max_last_used_at' => 'datetime',
        ];
    }

    public function browserTokens(): HasMany
    {
        return $this->hasMany(BrowserToken::class);
    }

    public function birds(): HasMany
    {
        return $this->hasMany(Bird::class)->withoutGlobalScope('current_user');
    }

    public function cages(): HasMany
    {
        return $this->hasMany(Cage::class)->withoutGlobalScope('current_user');
    }

    public function breedingPairs(): HasMany
    {
        return $this->hasMany(BreedingPair::class)->withoutGlobalScope('current_user');
    }

    public function eggs(): HasMany
    {
        return $this->hasMany(Egg::class)->withoutGlobalScope('current_user');
    }
}
