<?php

namespace App\Http\Controllers;

use App\Models\SocialEvent;
use App\Support\Geo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Front page: upcoming public runs and rides near the viewer, plus what the
 * people they follow are organising.
 */
class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $type = in_array($request->query('type'), SocialEvent::TYPES, true) ? $request->query('type') : null;

        // Where is "local"? A location shared from the browser wins, then the saved home area.
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $origin = null;
        if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180) {
            $origin = ['lat' => (float) $lat, 'lng' => (float) $lng, 'label' => 'your current location'];
        } elseif ($user?->hasHomeLocation()) {
            $origin = ['lat' => $user->home_lat, 'lng' => $user->home_lng, 'label' => $user->home_location ?: 'your home area'];
        }

        $radius = (int) $request->query('radius', $user->feed_radius_km ?? 50);
        $radius = max(5, min(500, $radius));

        $query = SocialEvent::query()->public()->upcoming()
            ->with('organiser')->withCount('attendees')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('starts_at');

        if ($origin) {
            $events = $query->withinBox($origin['lat'], $origin['lng'], $radius)->limit(500)->get()
                ->each(fn ($e) => $e->distance = Geo::distanceKm($origin['lat'], $origin['lng'], $e->meeting_lat, $e->meeting_lng))
                ->filter(fn ($e) => $e->distance <= $radius)
                ->take(60)->values();
        } else {
            $events = $query->limit(30)->get();
        }

        $fromFollowing = collect();
        if ($user) {
            $fromFollowing = SocialEvent::query()->public()->upcoming()
                ->whereIn('user_id', $user->following()->select('users.id'))
                ->with('organiser')->withCount('attendees')
                ->orderBy('starts_at')->limit(10)->get();
        }

        $mine = $user
            ? $user->organisedEvents()->upcoming()->withCount('attendees')->orderBy('starts_at')->limit(5)->get()
                ->merge(SocialEvent::upcoming()->whereHas('attendees', fn ($q) => $q->whereKey($user->id))
                    ->where('user_id', '!=', $user->id)->withCount('attendees')->orderBy('starts_at')->limit(5)->get())
                ->sortBy('starts_at')->values()
            : collect();

        return view('feed', compact('events', 'fromFollowing', 'mine', 'origin', 'radius', 'type'));
    }
}
