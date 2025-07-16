<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UrbanClimateDistance extends Model
{
    use HasFactory;

    protected $fillable = [
        'shape_from_id',
        'shape_to_id',
        'distance',
    ];

    protected $casts = [
        'distance' => 'decimal:2',
    ];

    public function climate(): BelongsTo
    {
        return $this->belongsTo(UrbanClimate::class);
    }

    public function shapeFrom(): BelongsTo
    {
        return $this->belongsTo(UrbanClimateShape::class, 'shape_from_id');
    }

    public function shapeTo(): BelongsTo
    {
        return $this->belongsTo(UrbanClimateShape::class, 'shape_to_id');
    }

    public static function getDistance($shapeFromId, $shapeToId)
    {
        return static::where(function ($query) use ($shapeFromId, $shapeToId) {
            $query->where('shape_from_id', $shapeFromId)
                ->where('shape_to_id', $shapeToId);
        })->orWhere(function ($query) use ($shapeFromId, $shapeToId) {
            $query->where('shape_from_id', $shapeToId)
                ->where('shape_to_id', $shapeFromId);
        })->first();
    }

    public static function getShapeDistances($shapeId)
    {
        $query = static::where('shape_from_id', $shapeId)
            ->orWhere('shape_to_id', $shapeId);

        return $query->get();
    }
}
