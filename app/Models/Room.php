<?php

namespace App\Models;

use App\Services\OrientationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_number',
        'height',
        'length',
        'width',
        'area',
        'angle',
        'coordinates',
    ];

    protected $casts = [
        'height' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'area' => 'decimal:2',
        'angle' => 'decimal:2',
        'coordinates' => 'array',
    ];

    protected $appends = ['orientation'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function walls(): HasMany
    {
        return $this->hasMany(Wall::class);
    }

    public function windows(): HasManyThrough
    {
        return $this->hasManyThrough(Window::class, Wall::class);
    }

    public function getOrientationAttribute()
    {
        return OrientationService::calculateOrientation($this->angle);
    }
}
