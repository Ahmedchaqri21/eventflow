<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Category;
use App\Models\Event;
use App\Models\Venue;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrganizerEventController extends Controller
{
    /**
     * Display a listing of the organizer's events.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Event::where('organizer_id', $user->id)
            ->with(['category', 'venue', 'sections']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $events = $query->latest()->paginate(10);

        return view('organizer.events.index', [
            'events' => $events,
            'totalCount' => Event::where('organizer_id', $user->id)->count(),
            'publishedCount' => Event::where('organizer_id', $user->id)->where('status', 'published')->count(),
            'draftCount' => Event::where('organizer_id', $user->id)->where('status', 'draft')->count(),
        ]);
    }

    /**
     * Show the form for creating a new event.
     */
    public function create(): View
    {
        return view('organizer.events.create', [
            'categories' => Category::all(),
            'venues' => Venue::all(),
        ]);
    }

    /**
     * Store a newly created event in storage.
     */
    public function store(StoreEventRequest $request, EventService $eventService): RedirectResponse
    {
        $event = $eventService->createEvent(
            $request->validated(),
            $request->file('image'),
            Auth::id()
        );

        return redirect()->route('organizer.events.index')
            ->with('success', "L'événement '{$event->title}' a été créé avec succès avec son plan de places !");
    }

    /**
     * Show the form for editing the specified event.
     */
    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return view('organizer.events.edit', [
            'event' => $event,
            'categories' => Category::all(),
            'venues' => Venue::all(),
        ]);
    }

    /**
     * Update the specified event in storage.
     */
    public function update(UpdateEventRequest $request, Event $event, EventService $eventService): RedirectResponse
    {
        $this->authorize('update', $event);

        $eventService->updateEvent(
            $event,
            $request->validated(),
            $request->file('image')
        );

        return redirect()->route('organizer.events.index')
            ->with('success', "L'événement a été mis à jour avec succès !");
    }

    /**
     * Remove the specified event from storage.
     */
    public function destroy(Event $event, EventService $eventService): RedirectResponse
    {
        $this->authorize('delete', $event);

        try {
            $eventService->deleteEvent($event);
            return redirect()->route('organizer.events.index')
                ->with('success', "L'événement a été supprimé.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Toggle status between published and draft.
     */
    public function toggleStatus(Event $event): RedirectResponse
    {
        $this->authorize('update', $event);

        $newStatus = ($event->status === 'published') ? 'draft' : 'published';
        $event->update(['status' => $newStatus]);

        $message = ($newStatus === 'published')
            ? "L'événement est maintenant publié et visible sur le catalogue !"
            : "L'événement a été dépublié et placé en brouillon.";

        return back()->with('success', $message);
    }
}
