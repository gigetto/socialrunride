<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, User $user): View
    {
        $viewer = $request->user();
        $events = $user->organisedEvents()->upcoming()
            ->when(! $viewer || ! $viewer->is($user), fn ($q) => $q->public())
            ->withCount('attendees')->orderBy('starts_at')->limit(50)->get();

        return view('profile.show', [
            'person' => $user->loadCount(['followers', 'following']),
            'events' => $events,
            'isMe' => $viewer && $viewer->is($user),
            'isFollowing' => $viewer && ! $viewer->is($user) && $viewer->isFollowing($user),
        ]);
    }
}
