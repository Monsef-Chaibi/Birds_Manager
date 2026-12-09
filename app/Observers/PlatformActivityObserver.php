<?php

namespace App\Observers;

use App\Models\AdminActivityLog;
use App\Models\Bird;
use App\Models\BreedingPair;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PlatformActivityObserver
{
    public function created(Model $model): void
    {
        [$event, $label] = match (true) {
            $model instanceof User => ['user.registered', $model->name ?: $model->email],
            $model instanceof Bird => ['bird.created', $model->name ?: $model->ring_number ?: __('Unnamed bird')],
            $model instanceof Cage => ['cage.created', $model->name],
            $model instanceof BreedingPair => ['breeding_pair.created', __('Breeding pair').' #'.$model->getKey()],
            $model instanceof Egg => ['egg.created', $model->egg_number],
            default => [null, null],
        };

        if ($event === null) {
            return;
        }

        AdminActivityLog::query()->create([
            'actor_user_id' => Auth::id(),
            'event' => $event,
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'subject_label' => $label,
        ]);
    }

    public function updated(Model $model): void
    {
        if (! $model instanceof User) {
            return;
        }

        $user = $model;

        if ($user->wasChanged('is_active')) {
            AdminActivityLog::query()->create([
                'actor_user_id' => Auth::id(),
                'event' => 'user.status_changed',
                'subject_type' => User::class,
                'subject_id' => $user->getKey(),
                'subject_label' => $user->name ?: $user->email,
                'properties' => ['is_active' => $user->is_active],
            ]);
        }

        if ($user->wasChanged('is_admin')) {
            AdminActivityLog::query()->create([
                'actor_user_id' => Auth::id(),
                'event' => 'user.role_changed',
                'subject_type' => User::class,
                'subject_id' => $user->getKey(),
                'subject_label' => $user->name ?: $user->email,
                'properties' => ['is_admin' => $user->is_admin],
            ]);
        }
    }
}
