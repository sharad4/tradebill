<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Ticket;
use App\Notifications\BookingConfirmed;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    use ApiResponse;

    public function store(Request $request, int $ticketId): JsonResponse
    {
        $ticket = Ticket::with('event')->findOrFail($ticketId);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        if ($ticket->availableQuantity() < $validated['quantity']) {
            return $this->error('Not enough tickets available', 422);
        }

        $booking = DB::transaction(function () use ($request, $ticket, $validated) {
            return Booking::create([
                'user_id'   => $request->user()->id,
                'ticket_id' => $ticket->id,
                'quantity'  => $validated['quantity'],
                'status'    => 'pending',
            ]);
        });

        return $this->created(
            $booking->load(['ticket.event', 'user']),
            'Booking created. Proceed to payment to confirm.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::with(['ticket.event', 'payment'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate($request->get('per_page', 15));

        return $this->success($bookings);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)->findOrFail($id);

        if ($booking->status === 'cancelled') {
            return $this->error('Booking is already cancelled', 422);
        }

        if ($booking->status === 'confirmed' && $booking->payment) {
            $booking->payment->update(['status' => 'refunded']);
        }

        $booking->update(['status' => 'cancelled']);

        return $this->success($booking->fresh(), 'Booking cancelled successfully');
    }
}
