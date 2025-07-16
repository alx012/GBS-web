<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UrbanClimate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'length',
        'width',
        'input_method',
    ];

    protected $casts = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function shapes(): HasMany
    {
        return $this->hasMany(UrbanClimateShape::class);
    }

    public function distances(): HasMany
    {
        return $this->hasMany(UrbanClimateDistance::class);
    }
}
