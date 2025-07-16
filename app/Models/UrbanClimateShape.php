<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UrbanClimateShape extends Model
{
    use HasFactory;

    protected $fillable = [
        'height',
        'area',
        'is_target',
        'coordinates',
        'type',
    ];

    protected $casts = [
        'coordinates' => 'array',
        'is_target' => 'boolean',
    ];

    public function climate(): BelongsTo
    {
        return $this->belongsTo(UrbanClimate::class);
    }

    public function distancesFrom(): HasMany
    {
        return $this->hasMany(UrbanClimateDistance::class, 'shape_from_id');
    }

    public function distancesTo(): HasMany
    {
        return $this->hasMany(UrbanClimateDistance::class, 'shape_to_id');
    }

    public function allDistances()
    {
        return UrbanClimateDistance::where('shape_from_id', $this->id)
            ->orWhere('shape_to_id', $this->id)
            ->get();
    }

    public function getDistanceTo(UrbanClimateShape $targetShape)
    {
        return UrbanClimateDistance::getDistance($this->id, $targetShape->id);
    }
}
