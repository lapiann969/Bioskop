<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Film;
use App\Models\Studio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index()
    {
        $schedules = Schedule::with(['film', 'studio'])
            ->orderByDesc('show_time')
            ->get();

        return view('admin.schedules.index', compact('schedules'));
    }

    public function create()
    {
        $films = Film::all();

        $studios = Studio::where('status', 'Active')->get();

        return view('admin.schedules.create', compact('films', 'studios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'studio_id' => [
                'required',
                Rule::exists('studios', 'id')->where('status', 'Active'),
            ],
            'show_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'show_time' => ['required', 'date_format:H:i'],
        ]);

        $studio = Studio::findOrFail($validated['studio_id']);

        $waktuTayang = $validated['show_date'] . ' ' . $validated['show_time'];

        Schedule::create([
            'film_id' => $validated['film_id'],
            'studio_id' => $studio->id,
            'show_time' => $waktuTayang,
            'price' => $this->hargaStudio($studio->name),
        ]);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal berhasil ditambahkan!');
    }

    public function show(Schedule $schedule)
    {
        $schedule->load(['film', 'studio']);

        return view('admin.schedules.show', compact('schedule'));
    }

    public function edit(Schedule $schedule)
    {
        $films = Film::all();

        $studios = Studio::all();

        return view('admin.schedules.edit', compact('schedule', 'films', 'studios'));
    }

    public function update(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'studio_id' => ['required', 'exists:studios,id'],
            'show_date' => ['required', 'date_format:Y-m-d'],
            'show_time' => ['required', 'date_format:H:i'],
        ]);

        $studio = Studio::findOrFail($validated['studio_id']);

        $waktuTayang = $validated['show_date'] . ' ' . $validated['show_time'];

        // Pertahankan harga lama jika studionya tidak berubah.
        $harga = $schedule->studio_id == $studio->id
            ? $schedule->price
            : $this->hargaStudio($studio->name);

        $schedule->update([
            'film_id' => $validated['film_id'],
            'studio_id' => $studio->id,
            'show_time' => $waktuTayang,
            'price' => $harga,
        ]);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal berhasil diperbarui!');
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal berhasil dihapus!');
    }

    private function hargaStudio(string $namaStudio): int
    {
        return match ($namaStudio) {
            'Studio 1', 'Studio 2' => 35000,
            'Studio VIP' => 50000,
            default => 35000,
        };
    }
}
