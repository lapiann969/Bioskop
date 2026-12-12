<?php

namespace App\Console\Commands;

use App\Models\Film;
use App\Models\Schedule;
use App\Models\Studio;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

#[Signature('app:generate-schedules')]
#[Description('Generate jadwal film untuk periode 9-15 Desember 2026')]
class GenerateSchedules extends Command
{
    public function handle(): int
    {
        $startDate = Carbon::parse('2026-12-09')->startOfDay();
        $endDate = Carbon::parse('2026-12-15')->endOfDay();

        try {
            DB::transaction(function () use ($startDate, $endDate) {
                // Pastikan belum ada jadwal pada periode target.
                if (
                    Schedule::whereBetween('show_time', [
                        $startDate,
                        $endDate,
                    ])->lockForUpdate()->exists()
                ) {
                    throw new RuntimeException(
                        'Periode 9-15 Desember sudah memiliki jadwal. Proses dibatalkan.'
                    );
                }

                // Ambil seluruh film Showing.
                $films = Film::where('status', 'Showing')
                    ->whereNotNull('duration')
                    ->where('duration', 120)
                    ->orderBy('id')
                    ->get();

                if ($films->count() !== 70) {
                    throw new RuntimeException(
                        'Jumlah film berdurasi 120 menit bukan 70. Proses dibatalkan.'
                    );
                }

                // Ambil tiga studio aktif.
                $studios = Studio::where('status', 'Active')
                    ->whereIn('name', [
                        'Studio 1',
                        'Studio 2',
                        'Studio VIP',
                    ])
                    ->orderBy('id')
                    ->get();

                if ($studios->count() !== 3) {
                    throw new RuntimeException(
                        'Tiga studio aktif tidak ditemukan. Proses dibatalkan.'
                    );
                }

                $prices = [
                    'Studio 1' => 35000,
                    'Studio 2' => 35000,
                    'Studio VIP' => 50000,
                ];

                // Jadwal lama untuk pemeriksaan bentrok.
                $occupied = Schedule::with('film')->get()
                    ->map(function ($schedule) {
                        return [
                            'studio_id' => $schedule->studio_id,
                            'start' => Carbon::parse($schedule->show_time),
                            'end' => Carbon::parse($schedule->show_time)
                                ->addMinutes(
                                    ($schedule->film?->duration ?? 120) + 20
                                ),
                        ];
                    })
                    ->all();

                $filmIndex = 0;
                $created = 0;

                // Setiap hari mendapat 10 film.
                // Studio yang mendapat 4 sesi dirotasi setiap hari.
                for ($day = 0; $day < 7; $day++) {
                    $date = $startDate->copy()->addDays($day);

                    $extraStudioIndex = $day % 3;

                    foreach ($studios as $studioIndex => $studio) {
                        $sessionCount = $studioIndex === $extraStudioIndex
                            ? 4
                            : 3;

                        for ($session = 0; $session < $sessionCount; $session++) {
                            $film = $films->get($filmIndex);

                            if (!$film) {
                                throw new RuntimeException(
                                    'Film tidak cukup untuk mengisi jadwal.'
                                );
                            }

                            $showTime = $date->copy()
                                ->setTime(10, 0)
                                ->addMinutes($session * 140);

                            $candidateEnd = $showTime->copy()
                                ->addMinutes($film->duration + 20);

                            // Periksa bentrok pada studio yang sama.
                            foreach ($occupied as $slot) {
                                if (
                                    $slot['studio_id'] === $studio->id
                                    && $showTime->lt($slot['end'])
                                    && $candidateEnd->gt($slot['start'])
                                ) {
                                    throw new RuntimeException(
                                        "Jadwal bentrok pada {$studio->name}, {$showTime}."
                                    );
                                }
                            }

                            Schedule::create([
                                'film_id' => $film->id,
                                'studio_id' => $studio->id,
                                'show_time' => $showTime,
                                'price' => $prices[$studio->name],
                            ]);

                            // Masukkan jadwal baru ke pemeriksaan berikutnya.
                            $occupied[] = [
                                'studio_id' => $studio->id,
                                'start' => $showTime,
                                'end' => $candidateEnd,
                            ];

                            $filmIndex++;
                            $created++;
                        }
                    }
                }

                if ($created !== 70 || $filmIndex !== 70) {
                    throw new RuntimeException(
                        'Jumlah jadwal tidak sesuai target 70. Transaksi dibatalkan.'
                    );
                }

                Log::info('GenerateSchedules berhasil', [
                    'total_jadwal' => $created,
                    'periode' => '2026-12-09 sampai 2026-12-15',
                ]);
            });

            $this->info('Berhasil membuat 70 jadwal film.');
            $this->info('Periode: 9-15 Desember 2026.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
