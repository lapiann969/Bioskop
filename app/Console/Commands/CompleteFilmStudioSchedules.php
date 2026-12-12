<?php

namespace App\Console\Commands;

use App\Models\Film;
use App\Models\Schedule;
use App\Models\Studio;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[\Illuminate\Console\Attributes\Signature(
    'app:complete-film-studio-schedules {--apply : Simpan jadwal ke database}'
)]
#[\Illuminate\Console\Attributes\Description(
    'Melengkapi jadwal setiap film di ketiga studio'
)]
class CompleteFilmStudioSchedules extends Command
{
    public function handle(): int
    {
        $startDate = '2026-12-09 00:00:00';
        $endDate = '2026-12-22 23:59:59';

        $studioNames = ['Studio 1', 'Studio 2', 'Studio VIP'];

        // Setiap studio memiliki jam berbeda untuk film pada urutan yang sama.
        $times = [
            'Studio 1' => [
                '09:40:00', '12:00:00', '14:20:00',
                '16:40:00', '19:00:00',
            ],
            'Studio 2' => [
                '10:20:00', '12:40:00', '15:00:00',
                '17:20:00', '19:40:00',
            ],
            'Studio VIP' => [
                '10:00:00', '12:20:00', '14:40:00',
                '17:00:00', '19:20:00',
            ],
        ];

        $prices = [
            'Studio 1' => 35000,
            'Studio 2' => 35000,
            'Studio VIP' => 50000,
        ];

        $studios = Studio::whereIn('name', $studioNames)
            ->get()
            ->keyBy('name');

        if ($studios->count() !== 3) {
            $this->error('Ketiga studio tidak ditemukan.');
            return self::FAILURE;
        }

        $films = Film::where('status', 'Showing')
            ->orderBy('id')
            ->get();

        if ($films->count() !== 70) {
            $this->error('Jumlah film Showing bukan 70. Dibatalkan.');
            return self::FAILURE;
        }

        $existing = Schedule::whereBetween('show_time', [
            $startDate,
            $endDate,
        ])->orderBy('id')->get();

        if ($existing->count() !== 70) {
            $this->error(
                'Jumlah jadwal lama bukan 70. Tidak ada perubahan.'
            );
            return self::FAILURE;
        }

        if ($existing->pluck('film_id')->unique()->count() !== 70) {
            $this->error(
                'Ada film dengan jadwal lama ganda atau tidak lengkap.'
            );
            return self::FAILURE;
        }

        $existingByFilm = $existing->keyBy('film_id');

        foreach ($films as $film) {
            if (!$existingByFilm->has($film->id)) {
                $this->error(
                    "Film {$film->title} belum memiliki jadwal lama."
                );
                return self::FAILURE;
            }
        }

        // Lindungi jadwal yang sudah dibayar.
        $bookings = DB::table('bookings')
            ->whereIn('schedule_id', $existing->pluck('id'))
            ->get();

        if (
            $bookings->count() !== 1 ||
            (int) $bookings[0]->id !== 40 ||
            (int) $bookings[0]->schedule_id !== 610 ||
            $bookings[0]->status !== 'Paid'
        ) {
            $this->error(
                'Data booking tidak sesuai. Proses dibatalkan demi keamanan.'
            );
            return self::FAILURE;
        }

        $protectedSchedule = $existing->firstWhere('id', 610);

        if (
            !$protectedSchedule ||
            (int) $protectedSchedule->film_id !== 67 ||
            (int) $protectedSchedule->studio_id !== $studios['Studio VIP']->id ||
            Carbon::parse($protectedSchedule->show_time)->format('Y-m-d H:i:s')
                !== '2026-12-13 12:20:00'
        ) {
            $this->error(
                'Jadwal booking #40 tidak sesuai kondisi yang diharapkan.'
            );
            return self::FAILURE;
        }

        // Tempatkan film ID 67 pada 13 Desember, urutan kedua.
        // Dengan demikian jadwal VIP 12:20 milik booking #40 tetap cocok.
        $protectedFilm = $films->firstWhere('id', 67);

        if (!$protectedFilm) {
            $this->error('Film ID 67 tidak ditemukan.');
            return self::FAILURE;
        }

        $films = $films->reject(fn ($film) => $film->id == 67)->values();
        $films->splice(21, 0, [$protectedFilm]);

        $plan = [];

        foreach ($films as $index => $film) {
            $dayOffset = intdiv($index, 5);
            $slotIndex = $index % 5;

            $date = Carbon::parse('2026-12-09')
                ->addDays($dayOffset)
                ->format('Y-m-d');

            $plan[$film->id] = [
                'date' => $date,
                'times' => [],
            ];

            foreach ($studioNames as $name) {
                $plan[$film->id]['times'][$name] =
                    $date . ' ' . $times[$name][$slotIndex];
            }
        }

        $this->info('Rencana jadwal berhasil diperiksa.');
        $this->line('Film: ' . $films->count());
        $this->line('Jadwal lama: ' . $existing->count());
        $this->line('Jadwal tambahan: 140');
        $this->line('Total akhir: 210');
        $this->line('Booking #40: dilindungi, tidak diubah.');

        if (!$this->option('apply')) {
            $this->newLine();
            $this->warn('MODE SIMULASI. Database belum diubah.');
            $this->line(
                'Jika rencana sudah benar, jalankan command dengan --apply.'
            );

            return self::SUCCESS;
        }

        if (!$this->confirm(
            'Simpan 210 jadwal sesuai rencana ini ke database?'
        )) {
            $this->warn('Dibatalkan. Database tidak diubah.');
            return self::SUCCESS;
        }

        try {
            DB::transaction(function () use (
                $existing,
                $films,
                $plan,
                $studios,
                $prices
            ) {
                $ids = $existing->pluck('id')->all();

                $lockedSchedules = DB::table('schedules')
                    ->whereIn('id', $ids)
                    ->lockForUpdate()
                    ->get();

                if ($lockedSchedules->count() !== 70) {
                    throw new RuntimeException(
                        'Jadwal berubah sejak simulasi.'
                    );
                }

                $lockedBookings = DB::table('bookings')
                    ->whereIn('schedule_id', $ids)
                    ->lockForUpdate()
                    ->get();

                if (
                    $lockedBookings->count() !== 1 ||
                    (int) $lockedBookings[0]->id !== 40 ||
                    (int) $lockedBookings[0]->schedule_id !== 610 ||
                    $lockedBookings[0]->status !== 'Paid'
                ) {
                    throw new RuntimeException(
                        'Booking berubah. Penyimpanan dibatalkan.'
                    );
                }

                $now = now();
                $newSchedules = [];

                foreach ($films as $film) {
                    $old = $existing->firstWhere(
                        'film_id',
                        $film->id
                    );

                    $dateTimes = $plan[$film->id]['times'];

                    // Jadwal lama selain ID 610 dipindahkan ke Studio 1.
                    if ((int) $old->id !== 610) {
                        DB::table('schedules')
                            ->where('id', $old->id)
                            ->update([
                                'studio_id' => $studios['Studio 1']->id,
                                'show_time' => $dateTimes['Studio 1'],
                                'price' => $prices['Studio 1'],
                                'updated_at' => $now,
                            ]);
                    }

                    // Jadwal Studio 2 selalu dibuat baru.
                    $newSchedules[] = [
                        'film_id' => $film->id,
                        'studio_id' => $studios['Studio 2']->id,
                        'show_time' => $dateTimes['Studio 2'],
                        'price' => $prices['Studio 2'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    // Film 67 sudah memiliki jadwal VIP yang dilindungi.
                    if ((int) $old->id !== 610) {
                        $newSchedules[] = [
                            'film_id' => $film->id,
                            'studio_id' => $studios['Studio VIP']->id,
                            'show_time' => $dateTimes['Studio VIP'],
                            'price' => $prices['Studio VIP'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    } else {
                        // Untuk film 67, Studio 1 juga perlu dibuat.
                        $newSchedules[] = [
                            'film_id' => $film->id,
                            'studio_id' => $studios['Studio 1']->id,
                            'show_time' => $dateTimes['Studio 1'],
                            'price' => $prices['Studio 1'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if (count($newSchedules) !== 140) {
                    throw new RuntimeException(
                        'Jumlah jadwal tambahan tidak tepat.'
                    );
                }

                DB::table('schedules')->insert($newSchedules);

                // Validasi hasil sebelum transaksi diselesaikan.
                $result = DB::table('schedules')
                    ->whereBetween('show_time', [
                        '2026-12-09 00:00:00',
                        '2026-12-22 23:59:59',
                    ])
                    ->get();

                if ($result->count() !== 210) {
                    throw new RuntimeException(
                        'Jumlah jadwal akhir bukan 210.'
                    );
                }

                foreach ($films as $film) {
                    $filmSchedules = $result->where(
                        'film_id',
                        $film->id
                    );

                    if (
                        $filmSchedules->count() !== 3 ||
                        $filmSchedules->pluck('studio_id')->unique()->count() !== 3 ||
                        $filmSchedules->pluck('show_time')->unique()->count() !== 3 ||
                        $filmSchedules->map(
                            fn ($row) => Carbon::parse($row->show_time)
                                ->format('Y-m-d')
                        )->unique()->count() !== 1
                    ) {
                        throw new RuntimeException(
                            "Validasi jadwal film {$film->id} gagal."
                        );
                    }
                }

                // Pastikan booking dan jadwal yang dilindungi tetap sama.
                $protected = DB::table('schedules')
                    ->where('id', 610)
                    ->first();

                if (
                    !$protected ||
                    (int) $protected->film_id !== 67 ||
                    (int) $protected->studio_id !== $studios['Studio VIP']->id ||
                    $protected->show_time !== '2026-12-13 12:20:00'
                ) {
                    throw new RuntimeException(
                        'Jadwal booking #40 berubah.'
                    );
                }
            });

            $this->newLine();
            $this->info('BERHASIL! 210 jadwal sudah disimpan.');
            $this->line('Setiap film sekarang memiliki tiga studio.');
            $this->line('Booking #40 tetap dipertahankan.');

            return self::SUCCESS;

        } catch (\Throwable $e) {
            $this->newLine();
            $this->error('Penyimpanan dibatalkan: ' . $e->getMessage());
            $this->line('Transaksi database sudah di-rollback.');

            return self::FAILURE;
        }
    }
}
