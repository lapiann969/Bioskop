<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Film;
use App\Models\Studio;
use Carbon\Carbon;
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
        $film = Film::findOrFail($validated['film_id']);

        $waktuTayang = $validated['show_date'] . ' ' . $validated['show_time'];

        // Cek bentrok jadwal & pastikan film sebelumnya sudah selesai (Revisi 1, 2, & 5)
        $pesanBentrok = $this->cekJadwalBentrok($studio, $film, $waktuTayang);
        if ($pesanBentrok) {
            return back()
                ->withInput()
                ->withErrors(['show_time' => $pesanBentrok]);
        }

        Schedule::create([
            'film_id' => $film->id,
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
        $film = Film::findOrFail($validated['film_id']);

        $waktuTayang = $validated['show_date'] . ' ' . $validated['show_time'];

        // Cek bentrok jadwal kecuali jadwal yang sedang diedit
        $pesanBentrok = $this->cekJadwalBentrok($studio, $film, $waktuTayang, $schedule->id);
        if ($pesanBentrok) {
            return back()
                ->withInput()
                ->withErrors(['show_time' => $pesanBentrok]);
        }

        // Pertahankan harga lama jika studionya tidak berubah.
        $harga = $schedule->studio_id == $studio->id
            ? $schedule->price
            : $this->hargaStudio($studio->name);

        $schedule->update([
            'film_id' => $film->id,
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

    /**
     * Validasi agar tidak ada jadwal bentrok di studio yang sama
     * dan memastikan film sebelumnya sudah selesai diputar.
     */
    private function cekJadwalBentrok(Studio $studio, Film $filmBaru, string $waktuTayang, ?int $ignoreScheduleId = null): ?string
    {
        $jedaStudio = 0; // Ubah ke 15 jika ingin jeda bersih-bersih studio 15 menit
        $durasiBaru = (int) ($filmBaru->duration ?? $filmBaru->runtime ?? 120);

        $mulaiBaru = Carbon::parse($waktuTayang);
        $selesaiBaru = $mulaiBaru->copy()->addMinutes($durasiBaru + $jedaStudio);

        $jadwalDiStudio = Schedule::with('film')
            ->where('studio_id', $studio->id)
            ->whereBetween('show_time', [
                $mulaiBaru->copy()->subDay()->startOfDay(),
                $mulaiBaru->copy()->addDay()->endOfDay(),
            ])
            ->when($ignoreScheduleId, fn ($query) => $query->where('id', '!=', $ignoreScheduleId))
            ->get();

        foreach ($jadwalDiStudio as $jadwalLama) {
            $durasiLama = (int) ($jadwalLama->film?->duration ?? $jadwalLama->film?->runtime ?? 120);
            $mulaiLama = Carbon::parse($jadwalLama->show_time);
            $selesaiLama = $mulaiLama->copy()->addMinutes($durasiLama + $jedaStudio);

            // Terjadi bentrok jika rentang waktu saling beririsan
            if ($mulaiBaru->lt($selesaiLama) && $selesaiBaru->gt($mulaiLama)) {
                $judulFilm = $jadwalLama->film->title ?? 'Film lain';

                return "Jadwal bentrok di {$studio->name}! Masih ada penayangan \"{$judulFilm}\" pukul {$mulaiLama->format('H:i')} - {$selesaiLama->format('H:i')} WIB (durasi {$durasiLama} menit).";
            }
        }

        return null;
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