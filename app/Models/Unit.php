<?php

namespace App\Models;

use App\Services\OrientationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_number',
        'area',
        'coordinates',
        'height',
        'length',
        'width',
        'angle',
    ];

    protected $casts = [
        'area' => 'decimal:2',
        'height' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'angle' => 'decimal:2',
        'coordinates' => 'array',
    ];

    protected $appends = ['orientation'];

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function getOrientationAttribute()
    {
        return OrientationService::calculateOrientation($this->angle);
    }
}
