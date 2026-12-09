<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use App\Models\Bird;
use App\Models\BrowserToken;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminUserManagement
{
    public function setActive(User $target, bool $isActive): void
    {
        Gate::authorize('access-admin');

        DB::transaction(function () use ($target, $isActive): void {
            $user = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if (! $isActive && $user->is(Auth::user())) {
                throw ValidationException::withMessages([
                    'user' => __('You cannot deactivate your own administrator account.'),
                ]);
            }

            if (! $isActive && $user->is_admin && User::query()
                ->where('is_admin', true)
                ->where('is_active', true)
                ->count() <= 1) {
                throw ValidationException::withMessages([
                    'user' => __('The last administrator account cannot be deactivated.'),
                ]);
            }

            $user->forceFill(['is_active' => $isActive])->save();

            if (! $isActive) {
                BrowserToken::query()->where('user_id', $user->getKey())->delete();

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->getKey())->delete();
                }
            }
        });
    }

    public function setAdministrator(User $target, bool $isAdmin): void
    {
        Gate::authorize('access-admin');

        DB::transaction(function () use ($target, $isAdmin): void {
            $user = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if (! $isAdmin && $user->is(Auth::user())) {
                throw ValidationException::withMessages([
                    'user' => __('You cannot remove your own administrator access.'),
                ]);
            }

            if ($isAdmin && ! $user->is_active) {
                throw ValidationException::withMessages([
                    'user' => __('An inactive account cannot be promoted.'),
                ]);
            }

            if (! $isAdmin && $user->is_admin && User::query()
                ->where('is_admin', true)
                ->where('is_active', true)
                ->count() <= 1) {
                throw ValidationException::withMessages([
                    'user' => __('The last administrator cannot be demoted.'),
                ]);
            }

            $user->forceFill(['is_admin' => $isAdmin])->save();
        });
    }

    public function delete(User $target): void
    {
        Gate::authorize('access-admin');

        DB::transaction(function () use ($target): void {
            $user = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if ($user->is(Auth::user())) {
                throw ValidationException::withMessages([
                    'user' => __('You cannot delete your own administrator account.'),
                ]);
            }

            if ($user->is_admin && User::query()->where('is_admin', true)->count() <= 1) {
                throw ValidationException::withMessages([
                    'user' => __('The last administrator account cannot be deleted.'),
                ]);
            }

            $birdIds = Bird::withoutGlobalScope('current_user')
                ->where('user_id', $user->getKey())
                ->pluck('id');
            $cageIds = DB::table('cages')->where('user_id', $user->getKey())->pluck('id');

            $hasForeignBreedingReferences = DB::table('breeding_pairs')
                ->where('user_id', '!=', $user->getKey())
                ->where(function ($query) use ($birdIds, $cageIds): void {
                    $query->whereIn('male_bird_id', $birdIds)
                        ->orWhereIn('female_bird_id', $birdIds)
                        ->orWhereIn('cage_id', $cageIds);
                })
                ->exists();
            $hasForeignEggReferences = DB::table('eggs')
                ->where('user_id', '!=', $user->getKey())
                ->where(function ($query) use ($birdIds, $cageIds): void {
                    $query->whereIn('father_bird_id', $birdIds)
                        ->orWhereIn('mother_bird_id', $birdIds)
                        ->orWhereIn('cage_id', $cageIds);
                })
                ->exists();

            if ($hasForeignBreedingReferences || $hasForeignEggReferences) {
                throw ValidationException::withMessages([
                    'user' => __('This account has breeding records referenced by another account and cannot be deleted safely.'),
                ]);
            }

            $label = $user->name ?: $user->email;
            AdminActivityLog::query()->create([
                'actor_user_id' => Auth::id(),
                'event' => 'user.deleted',
                'subject_type' => User::class,
                'subject_id' => $user->getKey(),
                'subject_label' => $label,
                'properties' => ['email' => $user->email],
            ]);

            DB::table('eggs')->where('user_id', $user->getKey())->delete();
            DB::table('breeding_pairs')->where('user_id', $user->getKey())->delete();
            DB::table('activities')->where('user_id', $user->getKey())->delete();
            DB::table('notes')->where('user_id', $user->getKey())->delete();
            DB::table('feeding_occurrences')->where('user_id', $user->getKey())->delete();
            DB::table('feeding_program_items')->where('user_id', $user->getKey())->delete();
            DB::table('feeding_programs')->where('user_id', $user->getKey())->delete();
            DB::table('foods')->where('user_id', $user->getKey())->delete();
            DB::table('incubation_settings')->where('user_id', $user->getKey())->delete();
            DB::table('activity_day_statuses')->where('user_id', $user->getKey())->delete();

            if ($birdIds->isNotEmpty()) {
                DB::table('birds')
                    ->whereIn('father_bird_id', $birdIds)
                    ->orWhereIn('mother_bird_id', $birdIds)
                    ->update(['father_bird_id' => null, 'mother_bird_id' => null]);
            }

            DB::table('cages')->where('user_id', $user->getKey())->delete();
            DB::table('birds')->where('user_id', $user->getKey())->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->getKey())->delete();
            }

            $user->delete();
        });
    }
}
