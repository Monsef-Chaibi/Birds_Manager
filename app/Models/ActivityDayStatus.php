<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityDayStatus extends Model
{
    use BelongsToCurrentUser;

    protected $fillable = ['activity_id', 'activity_date', 'status'];

    protected $casts = ['activity_date' => 'date'];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}
