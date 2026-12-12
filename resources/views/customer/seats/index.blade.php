@extends('layouts.customer')

@section('content')
    @php
        $studioName = $schedule->studio->name;
        $seatRows = $seats->groupBy(function ($seat) {
            return preg_replace('/\d+$/', '', $seat->seat_number);
        });

        $isVip = $studioName === 'Studio VIP';
        $isStudioTwo = $studioName === 'Studio 2';
    @endphp

    <style>
        .seat-checkbox {
            display: none;
        }

        .seat-label {
            display: inline-block;
            width: 40px;
            height: 40px;
            line-height: 40px;
            text-align: center;
            background-color: #444;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.2s ease;
            user-select: none;
            font-size: 13px;
            font-weight: 600;
        }

        .seat-label:hover {
            background-color: #666;
            transform: translateY(-2px);
        }

        .seat-checkbox:checked+.seat-label {
            background-color: #ffc107;
            color: #111;
            font-weight: bold;
            box-shadow: 0 0 10px rgba(255, 193, 7, 0.4);
        }

        .seat-checkbox:disabled+.seat-label {
            background-color: #28a745;
            color: white;
            cursor: not-allowed;
            opacity: 0.75;
        }

        .screen-display {
            transform: perspective(200px) rotateX(-5deg);
            letter-spacing: 3px;
        }

        .seat-map {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            width: 100%;
            overflow-x: auto;
            padding: 10px 0 20px;
        }

        .seat-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-width: max-content;
        }

        .row-label {
            width: 22px;
            color: #ffc107;
            font-weight: bold;
            font-size: 13px;
            text-align: center;
            margin-right: 5px;
        }

        .seat-aisle {
            width: 24px;
            flex-shrink: 0;
        }

        /* Studio 2: susunan baris bergeser */
        .studio-two .seat-row:nth-child(even) {
            transform: none;
        }

        /* Studio VIP: kursi lebih besar dan jarak lebih lega */
        .studio-vip .seat-row {
            gap: 13px;
        }

        .studio-vip .seat-label {
            width: 46px;
            height: 46px;
            line-height: 46px;
            border-radius: 9px;
            font-size: 14px;
            background-color: #51432b;
            border: 1px solid #a88943;
        }

        .studio-vip .seat-checkbox:checked+.seat-label {
            background-color: #ffc107;
            color: #111;
            border-color: #ffc107;
        }

        .studio-vip .seat-checkbox:disabled+.seat-label {
            background-color: #28a745;
            border-color: #28a745;
        }

        @media (max-width: 576px) {
            .seat-label {
                width: 32px;
                height: 32px;
                line-height: 32px;
                font-size: 11px;
            }

            .seat-row {
                gap: 6px;
            }

            .seat-aisle {
                width: 12px;
            }

            .studio-two .seat-row:nth-child(even) {
                transform: translateX(8px);
            }

            .studio-vip .seat-row {
                gap: 8px;
            }

            .studio-vip .seat-label {
                width: 38px;
                height: 38px;
                line-height: 38px;
                font-size: 12px;
            }
        }

        .seat-row-label {
            width: 32px;
            min-width: 32px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;

            color: #facc15;
            background: #343a40;
            border: 1px solid #facc15;
            border-radius: 8px;

            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.5px;
        }
    </style>

    <div class="container my-5" style="padding-top: 60px;">

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger mb-3">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-4">
            <a href="{{ route('schedules.index', ['film_id' => $schedule->film_id]) }}" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali ke Jadwal
            </a>
        </div>

        <div class="row">

            <!-- Denah Kursi -->
            <div class="col-lg-8 mb-4">
                <div class="card bg-secondary text-white border-0 shadow p-4 text-center">

                    <h4 class="mb-2 text-warning">
                        Pilih Kursi - {{ $studioName }}
                    </h4>

                    <p class="text-white-50 small mb-4">
                        @if ($isVip)
                            Studio eksklusif · 24 kursi
                        @elseif ($isStudioTwo)
                            Susunan kursi staggered
                        @else
                            Susunan kursi reguler
                        @endif
                    </p>

                    <div class="w-100 bg-light text-dark fw-bold py-2 mb-5 rounded shadow screen-display">
                        LAYAR BIOSKOP
                    </div>

                    <form action="{{ route('bookings.store') }}" method="POST" id="seatForm">
                        @csrf

                        <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">

                        <div class="seat-map {{ $isVip ? 'studio-vip' : ($isStudioTwo ? 'studio-two' : 'studio-one') }}">

                            @forelse ($seatRows as $rowName => $rowSeats)
                                <div class="seat-row">

                                    <div class="row-label">
                                        {{ $rowName }}
                                    </div>

                                    @foreach ($rowSeats as $seatIndex => $seat)
                                        @if ($isVip ? $seatIndex === 3 : $seatIndex === 5)
                                            <div class="seat-aisle"></div>
                                        @endif

                                        @php
                                            $isBooked = in_array($seat->id, $bookedSeats);
                                        @endphp

                                        <div>
                                            <input type="checkbox" name="selected_seats[]" value="{{ $seat->id }}"
                                                id="seat-{{ $seat->id }}" class="seat-checkbox"
                                                data-seat-name="{{ $seat->seat_number }}"
                                                {{ $isBooked ? 'disabled' : '' }}>

                                            <label for="seat-{{ $seat->id }}" class="seat-label shadow-sm"
                                                title="Kursi {{ $seat->seat_number }}">
                                                {{ $seat->seat_number }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <p class="text-white-50">
                                    Data kursi belum tersedia untuk studio ini.
                                </p>
                            @endforelse

                        </div>
                    </form>
                </div>

                <!-- Keterangan Warna -->
                <div class="d-flex justify-content-center flex-wrap gap-4 mt-3 text-white">
                    <div>
                        <span class="d-inline-block rounded" style="width:15px;height:15px;background:#444;"></span>
                        Tersedia
                    </div>

                    <div>
                        <span class="d-inline-block rounded" style="width:15px;height:15px;background:#ffc107;"></span>
                        Dipilih
                    </div>

                    <div>
                        <span class="d-inline-block rounded" style="width:15px;height:15px;background:#28a745;"></span>
                        Terisi
                    </div>
                </div>
            </div>

            <!-- Ringkasan Pesanan -->
            <div class="col-lg-4">
                <div class="card bg-black text-white border-secondary shadow sticky-top" style="top: 100px;">
                    <div class="card-body">

                        <h5 class="card-title text-warning fw-bold border-bottom border-secondary pb-3 mb-3">
                            Ringkasan Pesanan
                        </h5>

                        <p class="mb-1">
                            <strong>Film:</strong> {{ $schedule->film->title }}
                        </p>

                        <p class="mb-1">
                            <strong>Studio:</strong> {{ $studioName }}
                        </p>

                        <p class="mb-1">
                            <strong>Tanggal:</strong>
                            {{ $schedule->show_time ? \Carbon\Carbon::parse($schedule->show_time)->format('d M Y') : '-' }}
                        </p>

                        <p class="mb-1">
                            <strong>Jam:</strong>
                            {{ $schedule->show_time ? \Carbon\Carbon::parse($schedule->show_time)->format('H:i') : '-' }}
                        </p>

                        <p class="mb-3">
                            <strong>Harga:</strong>
                            Rp {{ number_format($schedule->price ?? 35000, 0, ',', '.') }} / tiket
                        </p>

                        <hr class="border-secondary">

                        <p class="mb-1">
                            <strong>Kursi Dipilih:</strong>
                            <span id="selectedSeatsText" class="text-warning fw-bold">-</span>
                        </p>

                        <p class="mb-4 fs-5">
                            <strong>Total:</strong>
                            <span id="totalPriceText" class="text-warning fw-bold">
                                Rp 0
                            </span>
                        </p>

                        <button type="button" onclick="submitBooking()" class="btn btn-warning w-100 fw-bold fs-5">
                            Lanjut Checkout
                            <i class="bi bi-arrow-right"></i>
                        </button>

                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        const checkboxes = document.querySelectorAll('.seat-checkbox:not(:disabled)');
        const selectedSeatsText = document.getElementById('selectedSeatsText');
        const totalPriceText = document.getElementById('totalPriceText');
        const seatForm = document.getElementById('seatForm');
        const ticketPrice = Number(@json($schedule->price ?? 35000));

        function updateSummary() {
            const selected = [];

            checkboxes.forEach(function(checkbox) {
                if (checkbox.checked) {
                    selected.push(checkbox.dataset.seatName);
                }
            });

            selectedSeatsText.textContent =
                selected.length > 0 ? selected.join(', ') : '-';

            const total = selected.length * ticketPrice;

            totalPriceText.textContent =
                'Rp ' + total.toLocaleString('id-ID');
        }

        checkboxes.forEach(function(checkbox) {
            checkbox.addEventListener('change', updateSummary);
        });

        window.submitBooking = function() {
            const selectedCount =
                Array.from(checkboxes).filter(cb => cb.checked).length;

            if (selectedCount === 0) {
                alert('Silakan pilih minimal 1 kursi terlebih dahulu!');
                return;
            }

            seatForm.submit();
        };

        updateSummary();
    </script>
@endsection
