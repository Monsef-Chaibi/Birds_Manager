<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Database\Factories\BirdFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Bird extends Model
{
    use BelongsToCurrentUser;

    /** @use HasFactory<BirdFactory> */
    use HasFactory;

    protected $fillable = ['name', 'ring_number', 'species', 'gender', 'color_mutations', 'date_of_birth', 'purchase_date', 'health_status', 'description', 'photo_path', 'father_bird_id', 'mother_bird_id', 'qr_token', 'qr_revoked_at'];

    protected static function booted(): void
    {
        static::creating(function (Bird $bird): void {
            $bird->qr_token ??= Str::random(48);
        });
    }

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'purchase_date' => 'date'];
    }

    public function cages(): BelongsToMany
    {
        return $this->belongsToMany(Cage::class, 'cage_bird')->withPivot(['assigned_at', 'removed_at'])->withTimestamps();
    }

    public function currentCage(): BelongsToMany
    {
        return $this->cages()->wherePivotNull('removed_at');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function fatherBird(): BelongsTo
    {
        return $this->belongsTo(self::class, 'father_bird_id');
    }

    public function motherBird(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mother_bird_id');
    }

    public function fatheredBirds(): HasMany
    {
        return $this->hasMany(self::class, 'father_bird_id');
    }

    public function motheredBirds(): HasMany
    {
        return $this->hasMany(self::class, 'mother_bird_id');
    }

    public function breedingPairsAsMale(): HasMany
    {
        return $this->hasMany(BreedingPair::class, 'male_bird_id');
    }

    public function breedingPairsAsFemale(): HasMany
    {
        return $this->hasMany(BreedingPair::class, 'female_bird_id');
    }

    public function eggsAsFather(): HasMany
    {
        return $this->hasMany(Egg::class, 'father_bird_id');
    }

    public function eggsAsMother(): HasMany
    {
        return $this->hasMany(Egg::class, 'mother_bird_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function feedingPrograms(): BelongsToMany
    {
        return $this->belongsToMany(FeedingProgram::class, 'feeding_program_bird');
    }

    public function qrUrl(): string
    {
        return $this->qrUrlForHost();
    }

    public function qrUrlForHost(?string $host = null): string
    {
        $url = route('qr.bird.scan', $this->qr_token);
        $host ??= config('qr.public_url');
        $path = parse_url($url, PHP_URL_PATH);

        return rtrim($host, '/').$path;
    }
}
