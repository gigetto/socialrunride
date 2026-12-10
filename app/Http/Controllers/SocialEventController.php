<?php

namespace App\Http\Controllers;

use App\Http\Requests\SocialEventRequest;
use App\Models\SocialEvent;
use App\Support\Gpx;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class SocialEventController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();

        return view('events.form', [
            'event' => new SocialEvent([
                'type' => $request->query('type') === 'ride' ? 'ride' : 'run',
                'visibility' => 'public',
                'meeting_lat' => $user->home_lat,
                'meeting_lng' => $user->home_lng,
            ]),
        ]);
    }

    public function store(SocialEventRequest $request): RedirectResponse
    {
        $user = $request->user();
        $upcoming = $user->organisedEvents()->upcoming()->count();
        if (! $user->limits()->allows('max_upcoming_events', $upcoming)) {
            throw ValidationException::withMessages(['title' => 'Your plan doesn’t allow more upcoming events right now.']);
        }

        $event = new SocialEvent($this->attributes($request));
        $event->organiser()->associate($user);
        $this->applyGpx($request, $event);
        $event->save();

        // The organiser is going to their own event.
        $event->attendees()->attach($user->id);

        return redirect()->route('events.show', $event)->with('status', 'Your '.strtolower($event->typeLabel()).' is live. Share the link with friends!');
    }

    public function show(Request $request, SocialEvent $event): View
    {
        $event->load(['organiser', 'attendees'])->loadCount('attendees');
        $user = $request->user();

        return view('events.show', [
            'event' => $event,
            'isGoing' => $user && $event->attendees->contains($user),
            'isOrganiser' => $user && $user->id === $event->user_id,
        ]);
    }

    public function edit(SocialEvent $event): View
    {
        Gate::authorize('update', $event);

        return view('events.form', ['event' => $event]);
    }

    public function update(SocialEventRequest $request, SocialEvent $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->fill($this->attributes($request));
        if ($request->boolean('remove_gpx') && ! $request->hasFile('gpx')) {
            $this->deleteGpx($event);
        }
        $this->applyGpx($request, $event);
        $event->save();

        return redirect()->route('events.show', $event)->with('status', 'Changes saved.');
    }

    public function destroy(SocialEvent $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $this->deleteGpx($event);
        $event->delete();

        return redirect()->route('feed')->with('status', 'Event deleted.');
    }

    public function gpx(SocialEvent $event): StreamedResponse
    {
        abort_unless($event->gpx_path && Storage::exists($event->gpx_path), 404);

        $name = $event->gpx_original_name ?: Str::slug($event->title).'.gpx';

        return Storage::download($event->gpx_path, $name, ['Content-Type' => 'application/gpx+xml']);
    }

    /** Add-to-calendar file. */
    public function ics(SocialEvent $event): Response
    {
        $esc = fn (string $s) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $s);
        $start = $event->starts_at->copy()->utc();
        // Rough duration: 1h, or longer for long routes.
        $minutes = max(60, (int) round(($event->distance_km ?? 0) * ($event->type === 'ride' ? 3 : 7)));
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//EN',
            'BEGIN:VEVENT',
            'UID:'.$event->code.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$start->copy()->addMinutes($minutes)->format('Ymd\THis\Z'),
            'SUMMARY:'.$esc($event->title),
            'LOCATION:'.$esc($event->meeting_point),
            'GEO:'.$event->meeting_lat.';'.$event->meeting_lng,
            'URL:'.route('events.show', $event),
            'DESCRIPTION:'.$esc(Str::limit((string) $event->description, 500)."\n".route('events.show', $event)),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($event->title).'.ics"',
        ]);
    }

    /** @return array<string, mixed> */
    private function attributes(SocialEventRequest $request): array
    {
        $data = $request->safe()->except(['gpx', 'remove_gpx', 'starts_at']);
        $data['starts_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $request->input('starts_at'), $request->input('timezone'))->utc();

        return $data;
    }

    private function applyGpx(SocialEventRequest $request, SocialEvent $event): void
    {
        if (! $request->hasFile('gpx')) {
            return;
        }

        $file = $request->file('gpx');
        try {
            $parsed = Gpx::parse((string) file_get_contents($file->getRealPath()));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['gpx' => $e->getMessage()]);
        }

        $this->deleteGpx($event);
        $event->gpx_path = $file->storeAs('gpx', Str::uuid().'.gpx');
        $event->gpx_original_name = Str::limit(basename($file->getClientOriginalName()), 180, '');
        $event->route = $parsed['points'];
        if (! $request->filled('distance_km')) {
            $event->distance_km = $parsed['distance_km'];
        }
    }

    private function deleteGpx(SocialEvent $event): void
    {
        if ($event->gpx_path) {
            Storage::delete($event->gpx_path);
        }
        $event->gpx_path = null;
        $event->gpx_original_name = null;
        $event->route = null;
    }
}
