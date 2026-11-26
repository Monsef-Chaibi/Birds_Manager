<?php

namespace App\Models;

use Database\Factories\IncubationSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncubationSetting extends Model
{
    /** @use HasFactory<IncubationSettingFactory> */
    use HasFactory;

    protected $fillable = ['species', 'minimum_days', 'maximum_days'];

    protected $casts = ['minimum_days' => 'integer', 'maximum_days' => 'integer'];
}
