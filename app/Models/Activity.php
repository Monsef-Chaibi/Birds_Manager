<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Activity extends Model
{
    protected $fillable = ['title', 'description', 'type', 'starts_at', 'ends_at', 'bird_id', 'cage_id', 'status', 'reminder_at'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'reminder_at' => 'datetime'];

    public function bird(): BelongsTo
    {
        return $this->belongsTo(Bird::class);
    }

    public function cage(): BelongsTo
    {
        return $this->belongsTo(Cage::class);
    }

    public function birds(): BelongsToMany
    {
        return $this->belongsToMany(Bird::class, 'activity_bird')->withTimestamps();
    }

    public function cages(): BelongsToMany
    {
        return $this->belongsToMany(Cage::class, 'activity_cage')->withTimestamps();
    }

    public function dailyStatuses(): HasMany
    {
        return $this->hasMany(ActivityDayStatus::class)->orderBy('activity_date');
    }

    public function isMultiDay(): bool
    {
        return $this->ends_at !== null
            && $this->starts_at->toDateString() !== $this->ends_at->toDateString();
    }

    public function syncDailyStatuses(): void
    {
        DB::transaction(function (): void {
            $activity = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $activity->isMultiDay()) {
                $hadDailyStatuses = $activity->dailyStatuses()->exists();
                $status = $activity->dailyStatuses()
                    ->whereDate('activity_date', $activity->starts_at->toDateString())
                    ->value('status');
                $activity->dailyStatuses()->delete();

                if ($status !== null) {
                    $activity->updateQuietly(['status' => $status]);
                } elseif ($hadDailyStatuses) {
                    $activity->updateQuietly(['status' => 'Pending']);
                }

                return;
            }

            $hasDailyStatuses = $activity->dailyStatuses()->exists();
            $dates = collect(CarbonPeriod::create(
                $activity->starts_at->toDateString(),
                $activity->ends_at->toDateString(),
            ))->map(fn ($date): string => $date->toDateString());

            $activity->dailyStatuses()
                ->where(function ($query) use ($activity): void {
                    $query->whereDate('activity_date', '<', $activity->starts_at->toDateString())
                        ->orWhereDate('activity_date', '>', $activity->ends_at->toDateString());
                })
                ->delete();

            foreach ($dates as $date) {
                $dayStatus = $activity->dailyStatuses()
                    ->whereDate('activity_date', $date)
                    ->first();

                if ($dayStatus === null) {
                    $activity->dailyStatuses()->create([
                        'activity_date' => $date,
                        'status' => $activity->status === 'Cancelled'
                            ? 'Cancelled'
                            : (! $hasDailyStatuses
                                && $activity->status === 'Completed'
                                && $date === $activity->starts_at->toDateString()
                                ? 'Completed'
                                : 'Pending'),
                    ]);
                }
            }

            $activity->syncOverallStatus();
        });
    }

    public function setDailyStatus(string $date, string $status): void
    {
        DB::transaction(function () use ($date, $status): void {
            $activity = self::query()->lockForUpdate()->findOrFail($this->getKey());
            $dayStatus = $activity->dailyStatuses()
                ->whereDate('activity_date', $date)
                ->firstOrFail();

            $dayStatus->update(['status' => $status]);
            $activity->syncOverallStatus();
        });
    }

    private function syncOverallStatus(): void
    {
        $statuses = $this->dailyStatuses()->pluck('status');
        $status = $statuses->every(fn (string $dayStatus): bool => $dayStatus === 'Completed')
            ? 'Completed'
            : ($statuses->every(fn (string $dayStatus): bool => $dayStatus === 'Cancelled')
                ? 'Cancelled'
                : 'Pending');

        $this->updateQuietly(['status' => $status]);
    }
}
