<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Filter extends Model
{
    use HasFactory;

    protected $fillable = [
        'table_name',
        'table_title',
        'field_name',
        'field_title',
        'is_numeric',
        'value_one',
        'value_two',
    ];

    protected $casts = [
    ];

    public function levels(): BelongsTo
    {
        return $this->belongsTo(Filter::class);
    }
}
