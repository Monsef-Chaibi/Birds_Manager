<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Database\Factories\EggFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Egg extends Model
{
    use BelongsToCurrentUser;

    /** @use HasFactory<EggFactory> */
    use HasFactory;

    public const STATUSES = ['Incubating', 'Hatched', 'Infertile', 'Failed', 'Removed'];

    protected $fillable = [
        'egg_number', 'cage_id', 'father_bird_id', 'mother_bird_id', 'species', 'laying_date',
        'incubation_start_date', 'minimum_incubation_days', 'maximum_incubation_days',
        'minimum_hatch_date', 'estimated_hatch_date', 'maximum_hatch_date', 'hatched_at', 'status',
        'notes', 'hatched_bird_id',
    ];

    protected function casts(): array
    {
        return [
            'laying_date' => 'date',
            'incubation_start_date' => 'date',
            'minimum_hatch_date' => 'date',
            'estimated_hatch_date' => 'date',
            'maximum_hatch_date' => 'date',
            'hatched_at' => 'date',
            'minimum_incubation_days' => 'integer',
            'maximum_incubation_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Egg $egg): void {
            $egg->egg_number ??= 'EGG-'.Str::upper((string) Str::ulid());
        });
    }

    public function scopeWithEggGroupCounts(Builder $query): void
    {
        $query->addSelect([
            'cage_eggs_count' => self::query()
                ->selectRaw('count(*)')
                ->from('eggs as cage_egg_records')
                ->whereColumn('cage_egg_records.cage_id', 'eggs.cage_id'),
            'pair_eggs_count' => self::query()
                ->selectRaw('count(*)')
                ->from('eggs as pair_egg_records')
                ->whereColumn('pair_egg_records.father_bird_id', 'eggs.father_bird_id')
                ->whereColumn('pair_egg_records.mother_bird_id', 'eggs.mother_bird_id'),
        ]);
    }

    public function cage(): BelongsTo
    {
        return $this->belongsTo(Cage::class);
    }

    public function fatherBird(): BelongsTo
    {
        return $this->belongsTo(Bird::class, 'father_bird_id');
    }

    public function motherBird(): BelongsTo
    {
        return $this->belongsTo(Bird::class, 'mother_bird_id');
    }

    public function hatchedBird(): BelongsTo
    {
        return $this->belongsTo(Bird::class, 'hatched_bird_id');
    }

    public function calendarColor(?int $approachingWindowDays = null): string
    {
        $approachingWindowDays ??= config('breeding.approaching_hatch_days', 3);

        return match ($this->status) {
            'Hatched' => '#16a34a',
            'Infertile' => '#7c3aed',
            'Failed' => '#dc2626',
            'Removed' => '#64748b',
            default => today()->greaterThanOrEqualTo($this->estimated_hatch_date->copy()->subDays($approachingWindowDays))
                && today()->lessThanOrEqualTo($this->maximum_hatch_date) ? '#f59e0b' : '#2563eb',
        };
    }
}
