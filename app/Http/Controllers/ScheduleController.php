<?php

namespace App\Http\Controllers;

use App\Models\Film;
use App\Models\Schedule;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $film = null;

        // Hanya jadwal mendatang dari film yang sedang tayang
        // dan studio yang berstatus Active.
        $query = Schedule::with(['film', 'studio'])
            ->where('show_time', '>=', now())
            ->whereHas('film', function ($q) {
                $q->where('status', 'Showing');
            })
            ->whereHas('studio', function ($q) {
                $q->where('status', 'Active');
            })
            ->orderBy('show_time');

        // Filter berdasarkan film jika pelanggan memilih film tertentu.
        if ($request->filled('film_id')) {
            $film = Film::findOrFail($request->film_id);
            $query->where('film_id', $film->id);
        }

        $schedules = $query->get();

        return view('customer.schedules.index', compact('schedules', 'film'));
    }

    public function show(Schedule $schedule)
    {
        $schedule->load(['film', 'studio']);

        // Cegah akses ke jadwal yang sudah lewat atau studio tidak aktif.
        if (
            $schedule->show_time->lt(now()) ||
            !$schedule->studio ||
            $schedule->studio->status !== 'Active' ||
            !$schedule->film ||
            $schedule->film->status !== 'Showing'
        ) {
            return redirect()
                ->route('schedules.index')
                ->with('error', 'Jadwal tayang sudah tidak tersedia.');
        }

        return redirect()->route('seats.index', $schedule->id);
    }
}
