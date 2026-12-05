<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Seat;

class SeatController extends Controller
{
    public function index($scheduleId)
    {
        $schedule = Schedule::with(['film', 'studio'])
            ->findOrFail($scheduleId);

        // Periksa ketersediaan jadwal.
        if (
            !$schedule->show_time ||
            $schedule->show_time->lt(now()) ||
            !$schedule->film ||
            $schedule->film->status !== 'Showing' ||
            !$schedule->studio ||
            $schedule->studio->status !== 'Active'
        ) {
            return redirect()
                ->route('schedules.index')
                ->with('error', 'Jadwal tayang sudah tidak tersedia.');
        }

        // Ambil kursi sesuai studio jadwal.
        $seats = Seat::where('studio_id', $schedule->studio_id)
            ->orderBy('seat_number')
            ->get();

        // Ambil kursi yang sudah dipesan.
        $bookedSeats = Booking::where('schedule_id', $scheduleId)
            ->whereIn('status', ['Pending', 'Paid'])
            ->get(['seats'])
            ->flatMap(function ($booking) {
                return $booking->seats ?? [];
            })
            ->unique()
            ->values()
            ->toArray();

        return view('customer.seats.index', compact(
            'schedule',
            'bookedSeats',
            'seats'
        ));
    }
}
