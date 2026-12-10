<?php

namespace App\Http\Controllers;

use App\Models\SocialEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RsvpController extends Controller
{
    public function store(Request $request, SocialEvent $event): RedirectResponse
    {
        $user = $request->user();

        if ($event->isPast()) {
            return back()->withErrors(['rsvp' => 'This event has already happened.']);
        }

        $result = DB::transaction(function () use ($event, $user) {
            // Lock the event row so two people can't take the last spot at once.
            $locked = SocialEvent::whereKey($event->id)->lockForUpdate()->first();
            if ($locked->attendees()->whereKey($user->id)->exists()) {
                return 'already';
            }
            $locked->loadCount('attendees');
            if ($locked->isFull()) {
                return 'full';
            }
            $locked->attendees()->attach($user->id);

            return 'ok';
        });

        return match ($result) {
            'full' => back()->withErrors(['rsvp' => 'Sorry, this event is full.']),
            default => back()->with('status', 'You’re going! See you there.'),
        };
    }

    public function destroy(Request $request, SocialEvent $event): RedirectResponse
    {
        if ($event->user_id === $request->user()->id) {
            return back()->withErrors(['rsvp' => 'You’re the organiser. Delete the event instead if it’s off.']);
        }

        $event->attendees()->detach($request->user()->id);

        return back()->with('status', 'You’re no longer going.');
    }
}
