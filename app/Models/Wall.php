<?php

namespace App\Models;

use App\Services\OrientationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wall extends Model
{
    use HasFactory;

    protected $fillable = [
        'height',
        'length',
        'area',
        'angle',
        'edge_coordinates',
    ];

    protected $casts = [
        'height' => 'decimal:2',
        'length' => 'decimal:2',
        'area' => 'decimal:2',
        'angle' => 'decimal:2',
        'edge_coordinates' => 'array',
    ];

    protected $appends = ['orientation'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function windows(): HasMany
    {
        return $this->hasMany(Window::class);
    }

    public function getOrientationAttribute()
    {
        return OrientationService::calculateOrientation($this->angle);
    }
}
