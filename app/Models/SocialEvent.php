<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A social run or ride. Named SocialEvent to avoid clashing with Laravel's Event facade.
 */
class SocialEvent extends Model
{
    use HasFactory;

    public const TYPES = ['run', 'ride'];

    public const VISIBILITIES = ['public', 'private'];

    protected $fillable = [
        'type', 'title', 'description', 'starts_at', 'timezone', 'meeting_point',
        'meeting_lat', 'meeting_lng', 'distance_km', 'pace', 'visibility',
        'max_attendees', 'gpx_path', 'gpx_original_name', 'route',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'meeting_lat' => 'float',
            'meeting_lng' => 'float',
            'distance_km' => 'float',
            'max_attendees' => 'integer',
            'route' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SocialEvent $event) {
            $event->code ??= static::newCode();
        });
    }

    public static function newCode(): string
    {
        do {
            $code = Str::lower(Str::random(10));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rsvps')->withTimestamps()->orderByPivot('created_at');
    }

    public function scopePublic(Builder $query): void
    {
        $query->where('visibility', 'public');
    }

    public function scopeUpcoming(Builder $query): void
    {
        // Keep events visible until a few hours after they start.
        $query->where('starts_at', '>=', now()->subHours(3));
    }

    /** Rough bounding box filter; exact distance is computed in PHP afterwards. */
    public function scopeWithinBox(Builder $query, float $lat, float $lng, float $radiusKm): void
    {
        $dLat = $radiusKm / 111.0;
        $dLng = $radiusKm / max(1.0, 111.0 * cos(deg2rad($lat)));

        $query->whereBetween('meeting_lat', [$lat - $dLat, $lat + $dLat])
            ->whereBetween('meeting_lng', [$lng - $dLng, $lng + $dLng]);
    }

    public function isPublic(): bool
    {
        return $this->visibility === 'public';
    }

    public function localStart(): CarbonInterface
    {
        return $this->starts_at->copy()->setTimezone($this->timezone ?: 'UTC');
    }

    public function spotsLeft(): ?int
    {
        if ($this->max_attendees === null) {
            return null;
        }

        $count = $this->attendees_count ?? $this->attendees()->count();

        return max(0, $this->max_attendees - $count);
    }

    public function isFull(): bool
    {
        return $this->spotsLeft() === 0;
    }

    public function isPast(): bool
    {
        return $this->starts_at->isBefore(now()->subHours(3));
    }

    public function distanceFrom(float $lat, float $lng): float
    {
        return \App\Support\Geo::distanceKm($lat, $lng, $this->meeting_lat, $this->meeting_lng);
    }

    public function typeLabel(): string
    {
        return $this->type === 'ride' ? 'Ride' : 'Run';
    }

    public function typeEmoji(): string
    {
        return $this->type === 'ride' ? '🚴' : '🏃';
    }
}
