<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class SchoolEvent extends Model
{
    protected $fillable = [
        'title',
        'body',
        'event_date',
        'expires_at',
        'image_path',
        'is_featured',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'date',
        'expires_at' => 'datetime',
        'is_featured' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Destacado primero; el resto por fecha de evento más cercana.
     */
    public function scopeOrderedForDisplay(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderBy('event_date')
            ->orderBy('id');
    }

    public function isVisible(): bool
    {
        return $this->expires_at && $this->expires_at->gt(now());
    }

    public static function visibleOrdered(): Collection
    {
        return static::query()->visible()->orderedForDisplay()->get();
    }

    public static function pastOrdered(): Collection
    {
        return static::query()->past()->orderByDesc('event_date')->orderByDesc('id')->get();
    }
}
