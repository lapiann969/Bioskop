<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Seat;
use Illuminate\Support\Facades\Auth;

class HistoryController extends Controller
{
    public function index()
    {
        $bookings = Booking::with([
            'schedule.film',
            'schedule.studio',
            'payment',
        ])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        // Ambil semua ID kursi dari riwayat booking.
        $allSeatIds = $bookings
            ->flatMap(fn($booking) => $booking->seats ?? [])
            ->unique()
            ->values();

        // Ubah ID kursi menjadi kode kursi.
        $seatNames = Seat::whereIn('id', $allSeatIds)
            ->pluck('seat_number', 'id');

        foreach ($bookings as $booking) {
            $booking->seat_names = collect($booking->seats ?? [])
                ->map(function ($seatId) use ($seatNames) {
                    return $seatNames->get((int) $seatId);
                })
                ->filter()
                ->values()
                ->all();
        }
        return view('customer.history.index', compact('bookings'));
    }
}
