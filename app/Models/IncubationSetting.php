<?php

namespace App\Models;

use Database\Factories\IncubationSettingFactory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class IncubationSetting extends Model
{
    /** @use HasFactory<IncubationSettingFactory> */
    use HasFactory;

    protected $fillable = ['species', 'minimum_days', 'maximum_days'];

    protected static function booted(): void
    {
        static::addGlobalScope('available_to_current_user', function (Builder $builder): void {
            $model = $builder->getModel();

            $builder->where(function (Builder $query) use ($model): void {
                $query->where($model->qualifyColumn('is_global'), true)
                    ->orWhere($model->qualifyColumn('user_id'), Auth::id() ?? 0);
            });
        });

        static::creating(function (IncubationSetting $setting): void {
            $userId = Auth::id();

            if ($userId === null) {
                throw new AuthenticationException;
            }

            $setting->setAttribute('user_id', $userId);
            $setting->setAttribute('is_global', false);
        });
    }

    protected function casts(): array
    {
        return [
            'minimum_days' => 'integer',
            'maximum_days' => 'integer',
            'is_global' => 'boolean',
        ];
    }
}
