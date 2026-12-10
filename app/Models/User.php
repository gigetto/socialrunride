<?php

namespace App\Models;

use App\Support\PlanLimits;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'email', 'password', 'google_id', 'avatar_url', 'bio',
    'home_location', 'home_lat', 'home_lng', 'feed_radius_km',
])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'home_lat' => 'float',
            'home_lng' => 'float',
            'feed_radius_km' => 'integer',
        ];
    }

    /** @return HasMany<SocialEvent, $this> */
    public function organisedEvents(): HasMany
    {
        return $this->hasMany(SocialEvent::class);
    }

    /** People this user follows (one-way). */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followee_id')->withTimestamps();
    }

    /** People who follow this user. */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'followee_id', 'follower_id')->withTimestamps();
    }

    public function isFollowing(User $other): bool
    {
        return $this->following()->whereKey($other->getKey())->exists();
    }

    public function hasHomeLocation(): bool
    {
        return $this->home_lat !== null && $this->home_lng !== null;
    }

    public function limits(): PlanLimits
    {
        return PlanLimits::for($this);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(collect($parts)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
    }
}
