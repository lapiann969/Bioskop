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
        $seatsQuery = Seat::where('studio_id', $schedule->studio_id);

        // Studio VIP hanya menampilkan 24 kursi pilihan.
        if ($schedule->studio?->name === 'Studio VIP') {
            $seatsQuery->whereIn('seat_number', [
                'A1',
                'A2',
                'A3',
                'A4',
                'A5',
                'A6',
                'B1',
                'B2',
                'B3',
                'B4',
                'B5',
                'B6',
                'C5',
                'C6',
                'C7',
                'C8',
                'C9',
                'C10',
                'D1',
                'D2',
                'D3',
                'D8',
                'D9',
                'D10',
            ]);
        }

        $seats = $seatsQuery->get()->sortBy(function ($seat) {
            preg_match('/^([A-Z]+)(\d+)$/', $seat->seat_number, $matches);

            return ($matches[1] ?? '') . str_pad(
                $matches[2] ?? '0',
                3,
                '0',
                STR_PAD_LEFT
            );
        })->values();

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
