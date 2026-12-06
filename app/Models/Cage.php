<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Database\Factories\CageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Cage extends Model
{
    use BelongsToCurrentUser;

    /** @use HasFactory<CageFactory> */
    use HasFactory;

    protected $fillable = ['name', 'type', 'capacity', 'location', 'description', 'photo_path', 'qr_token', 'qr_revoked_at'];

    protected $casts = ['capacity' => 'integer'];

    protected static function booted(): void
    {
        static::creating(function (Cage $cage): void {
            if (blank($cage->name)) {
                $cage->name = static::nextNumberedName();
            }

            $cage->qr_token ??= Str::random(48);
        });
    }

    public static function nextNumberedName(): string
    {
        $highestNumber = static::query()
            ->pluck('name')
            ->map(fn (string $name): int => preg_match('/^C-(\d+)$/', $name, $matches) === 1 ? (int) $matches[1] : 0)
            ->max() ?? 0;

        return 'C-'.str_pad((string) ($highestNumber + 1), 2, '0', STR_PAD_LEFT);
    }

    public function birds(): BelongsToMany
    {
        return $this->belongsToMany(Bird::class, 'cage_bird')->withPivot(['assigned_at', 'removed_at'])->withTimestamps();
    }

    public function currentBirds(): BelongsToMany
    {
        return $this->birds()->wherePivotNull('removed_at');
    }

    public function breedingPairs(): HasMany
    {
        return $this->hasMany(BreedingPair::class);
    }

    public function eggs(): HasMany
    {
        return $this->hasMany(Egg::class);
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'activity_cage')->withTimestamps();
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function feedingPrograms(): BelongsToMany
    {
        return $this->belongsToMany(FeedingProgram::class, 'feeding_program_cage');
    }

    public function qrUrl(): string
    {
        return $this->qrUrlForHost();
    }

    public function qrUrlForHost(?string $host = null): string
    {
        $url = route('qr.cage.scan', $this->qr_token);
        $host ??= config('qr.public_url');
        $path = parse_url($url, PHP_URL_PATH);

        return rtrim($host, '/').$path;
    }
}
