<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PromptTemplate extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'model',
        'color',
        'tools',
        'permission_mode',
        'content',
        'raw_content',
        'is_enabled',
        'source',
        'imported_at',
    ];

    protected $casts = [
        'tools' => 'array',
        'is_enabled' => 'boolean',
        'imported_at' => 'datetime',
    ];

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }
}
