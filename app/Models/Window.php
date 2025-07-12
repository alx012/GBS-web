<?php

namespace App\Models;

use App\Services\OrientationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Window extends Model
{
    use HasFactory;

    protected $fillable = [
        'height',
        'length',
        'area',
        'angle',
    ];

    protected $casts = [
        'height' => 'decimal:2',
        'length' => 'decimal:2',
        'area' => 'decimal:2',
        'angle' => 'decimal:2',
    ];

    protected $appends = ['orientation'];

    public function wall(): BelongsTo
    {
        return $this->belongsTo(Wall::class);
    }

    public function getOrientationAttribute()
    {
        return OrientationService::calculateOrientation($this->angle);
    }
}
