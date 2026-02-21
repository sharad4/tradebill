<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    use ApiResponse;

    private const CACHE_TTL = 300; // 5 minutes
    private const CACHE_KEY = 'events_list';

    public function index(Request $request): JsonResponse
    {
        $cacheKey = self::CACHE_KEY . '_' . md5(serialize($request->query()));

        $events = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($request) {
            return Event::query()
                ->searchByTitle($request->search)
                ->filterByDate($request->date_from, $request->date_to)
                ->when($request->location, fn ($q) => $q->where('location', 'LIKE', "%{$request->location}%"))
                ->with('organizer:id,name,email')
                ->withCount('tickets')
                ->orderBy('date')
                ->paginate($request->get('per_page', 15));
        });

        return $this->success($events);
    }

    public function show(int $id): JsonResponse
    {
        $event = Event::with(['tickets', 'organizer:id,name,email'])->findOrFail($id);

        return $this->success($event);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Event::class);

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'date'        => ['required', 'date', 'after:now'],
            'location'    => ['required', 'string', 'max:255'],
        ]);

        $event = Event::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        $this->clearEventCache();

        return $this->created($event->load('organizer:id,name,email'), 'Event created successfully');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $event = Event::findOrFail($id);

        Gate::authorize('update', $event);

        $validated = $request->validate([
            'title'       => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'date'        => ['sometimes', 'date', 'after:now'],
            'location'    => ['sometimes', 'string', 'max:255'],
        ]);

        $event->update($validated);

        $this->clearEventCache();

        return $this->success($event->fresh('organizer'), 'Event updated successfully');
    }

    public function destroy(int $id): JsonResponse
    {
        $event = Event::findOrFail($id);

        Gate::authorize('delete', $event);

        $event->delete();

        $this->clearEventCache();

        return $this->success(null, 'Event deleted successfully');
    }

    private function clearEventCache(): void
    {
        Cache::flush(); // Flush event-related cache keys
    }
}
