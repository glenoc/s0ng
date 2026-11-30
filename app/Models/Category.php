<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'visible_from',
        'visible_until',
    ];

    protected $casts = [
        'visible_from' => 'date',
        'visible_until' => 'date',
    ];

    public function songs(): BelongsToMany
    {
        return $this->belongsToMany(Song::class);
    }

    public function scopeVisibleOn(Builder $query, string $date): void
    {
        $query->where(function (Builder $query) use ($date) {
            $query->whereNull('visible_from')->orWhereDate('visible_from', '<=', $date);
        })->where(function (Builder $query) use ($date) {
            $query->whereNull('visible_until')->orWhereDate('visible_until', '>=', $date);
        });
    }

    public function isVisibleToday(): bool
    {
        $today = now()->toDateString();

        return (!$this->visible_from || $this->visible_from->toDateString() <= $today)
            && (!$this->visible_until || $this->visible_until->toDateString() >= $today);
    }
}
