<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventDoubleBooking
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && $request->route('id')) {
            $ticketId = $request->route('id');
            $userId   = $request->user()?->id;

            if ($userId) {
                $alreadyBooked = Booking::where('user_id', $userId)
                    ->where('ticket_id', $ticketId)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->exists();

                if ($alreadyBooked) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You already have an active booking for this ticket.',
                    ], 422);
                }
            }
        }
        return $next($request);
    }
}
