<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Event;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Display public catalogue with multi-criteria filters.
     */
    public function index(Request $request): View
    {
        $query = Event::published()
            ->with(['category', 'venue', 'sections']);

        // Search text
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('venue', function ($vQ) use ($search) {
                      $vQ->where('name', 'like', "%{$search}%")
                         ->orWhere('city', 'like', "%{$search}%");
                  });
            });
        }

        // Category filter
        if ($categorySlug = $request->input('category')) {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        // City filter
        if ($city = $request->input('city')) {
            $query->whereHas('venue', function ($q) use ($city) {
                $q->where('city', $city);
            });
        }

        // Date filter
        if ($dateFilter = $request->input('date')) {
            $now = Carbon::now();
            if ($dateFilter === 'today') {
                $query->whereDate('start_time', $now->toDateString());
            } elseif ($dateFilter === 'this_weekend') {
                $friday = $now->copy()->endOfWeek()->subDays(2)->startOfDay();
                $sunday = $now->copy()->endOfWeek()->endOfDay();
                $query->whereBetween('start_time', [$friday, $sunday]);
            } elseif ($dateFilter === 'this_month') {
                $query->whereMonth('start_time', $now->month)
                      ->whereYear('start_time', $now->year);
            }
        } else {
            // Default: show upcoming events
            $query->where('start_time', '>=', now());
        }

        // Price filtering
        if ($minPrice = $request->input('min_price')) {
            $query->whereHas('sections', function ($q) use ($minPrice) {
                $q->where('price', '>=', (float) $minPrice);
            });
        }

        if ($maxPrice = $request->input('max_price')) {
            $query->whereHas('sections', function ($q) use ($maxPrice) {
                $q->where('price', '<=', (float) $maxPrice);
            });
        }

        // Sorting
        $sort = $request->input('sort', 'date_asc');
        switch ($sort) {
            case 'date_desc':
                $query->orderBy('start_time', 'desc');
                break;
            case 'title_asc':
                $query->orderBy('title', 'asc');
                break;
            case 'date_asc':
            default:
                $query->orderBy('start_time', 'asc');
                break;
        }

        $events = $query->paginate(9)->withQueryString();
        $categories = Category::all();
        $cities = Venue::select('city')->distinct()->pluck('city');

        return view('events.index', [
            'events' => $events,
            'categories' => $categories,
            'cities' => $cities,
        ]);
    }

    /**
     * Display the specified event.
     */
    public function show(string $slug): View
    {
        $event = Event::where('slug', $slug)
            ->with(['category', 'venue', 'sections', 'organizer'])
            ->firstOrFail();

        // Enforce authorization policy if not published
        if ($event->status !== 'published') {
            $this->authorize('view', $event);
        }

        return view('events.show', [
            'event' => $event,
            'sections' => $event->sections,
        ]);
    }
}
