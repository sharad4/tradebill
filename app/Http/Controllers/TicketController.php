<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    use ApiResponse;

    public function store(Request $request, int $eventId): JsonResponse
    {
        $event = Event::findOrFail($eventId);

        Gate::authorize('update', $event);

        $validated = $request->validate([
            'type'     => ['required', 'string', 'max:100'],
            'price'    => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $ticket = $event->tickets()->create($validated);

        return $this->created($ticket, 'Ticket created successfully');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $ticket = Ticket::with('event')->findOrFail($id);

        Gate::authorize('update', $ticket->event);

        $validated = $request->validate([
            'type'     => ['sometimes', 'string', 'max:100'],
            'price'    => ['sometimes', 'numeric', 'min:0'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $ticket->update($validated);

        return $this->success($ticket, 'Ticket updated successfully');
    }

    public function destroy(int $id): JsonResponse
    {
        $ticket = Ticket::with('event')->findOrFail($id);

        Gate::authorize('update', $ticket->event);

        $ticket->delete();

        return $this->success(null, 'Ticket deleted successfully');
    }
}
