<?php

namespace App\Models;

use App\Services\OrientationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'angle',
        'input_method',
    ];

    protected $casts = [
        'angle' => 'decimal:2',
    ];

    protected $appends = ['orientation'];

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(Level::class);
    }

    public function climates(): HasMany
    {
        return $this->hasMany(UrbanClimate::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getOrientationAttribute()
    {
        return OrientationService::calculateOrientation($this->angle);
    }
}
