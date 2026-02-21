<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 2 Admins
        User::factory()->admin()->createMany([
            ['name' => 'Admin One', 'email' => 'admin1@example.com', 'password' => Hash::make('password')],
            ['name' => 'Admin Two', 'email' => 'admin2@example.com', 'password' => Hash::make('password')],
        ]);

        // 3 Organizers
        $organizers = User::factory()->organizer()->count(3)->create();
        $organizers[0]->update(['email' => 'organizer1@example.com']);
        $organizers[1]->update(['email' => 'organizer2@example.com']);
        $organizers[2]->update(['email' => 'organizer3@example.com']);

        // 10 Customers
        $customers = User::factory()->customer()->count(10)->create();

        // 5 Events (assigned to organizers)
        $events = collect();
        foreach (range(1, 5) as $i) {
            $events->push(Event::factory()->create([
                'created_by' => $organizers->random()->id,
                'title'      => "Event {$i}: " . fake()->sentence(3),
            ]));
        }

        // 15 Tickets (3 per event)
        $tickets = collect();
        foreach ($events as $event) {
            $tickets = $tickets->merge(
                Ticket::factory()->count(3)->create(['event_id' => $event->id])
            );
        }

        // 20 Bookings
        foreach (range(1, 20) as $i) {
            $customer = $customers->random();
            $ticket   = $tickets->random();

            $booking = Booking::factory()->confirmed()->create([
                'user_id'   => $customer->id,
                'ticket_id' => $ticket->id,
                'quantity'  => rand(1, 3),
            ]);

            // Create payments for confirmed bookings
            Payment::factory()->create([
                'booking_id' => $booking->id,
                'amount'     => $ticket->price * $booking->quantity,
            ]);
        }
    }
}
