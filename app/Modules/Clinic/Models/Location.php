<?php

namespace App\Modules\Clinic\Models;

use App\Modules\Cms\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['opening_hours' => 'array', 'is_active' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(StaffMember::class);
    }

    /** Specialitățile oferite în această locație (afișate pe site, harta județului). */
    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class)->orderBy('sort')->orderBy('name');
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('name');
    }

    /** Intervalele de funcționare pentru o zi (1 = luni ... 7 = duminică). @return list<array{0:string,1:string}> */
    public function hoursFor(int $isoWeekday): array
    {
        return $this->opening_hours[(string) $isoWeekday] ?? [];
    }
}
