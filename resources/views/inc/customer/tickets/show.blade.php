@extends('layouts.customer')

@push('styles')
    <style>
        .ticket-container {
            max-width: 700px;
            padding-top: 120px;
            padding-bottom: 50px;
        }

        .ticket-card {
            background: #111;
            color: #fff;
            border: 1px solid #eab308;
            border-radius: 16px;
            overflow: hidden;
        }

        .ticket-header {
            background: #eab308;
            color: #212529;
            padding: 22px;
        }

        .ticket-code {
            font-size: 1.7rem;
            font-weight: 800;
            letter-spacing: 2px;
            overflow-wrap: anywhere;
        }

        .ticket-label {
            color: #adb5bd;
            font-size: .85rem;
        }

        .ticket-value {
            font-weight: 600;
        }

        .ticket-qr {
            background: white;
            display: inline-block;
            padding: 10px;
            border-radius: 12px;
        }

        .ticket-qr img {
            width: 190px;
            height: 190px;
            display: block;
        }


        @media print {
            @page {
                size: A4;
                margin: 10mm;
            }

            html,
            body {
                background: white !important;
                margin: 0 !important;
                padding: 0 !important;
                min-height: 0 !important;
            }

            /* Sembunyikan seluruh elemen halaman */
            body * {
                visibility: hidden !important;
            }

            /* Tampilkan hanya kartu e-ticket */
            .ticket-card,
            .ticket-card * {
                visibility: visible !important;
            }

            /* Posisikan tiket di halaman cetak */
            .ticket-container {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .ticket-card {
                position: relative !important;
                width: 100% !important;
                margin: 0 auto !important;
                color: black !important;
                background: white !important;
                border: 2px solid black !important;
                border-radius: 12px !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .ticket-header {
                background: #eab308 !important;
                color: black !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .ticket-label {
                color: #555 !important;
            }

            .ticket-value,
            .ticket-code {
                color: black !important;
            }

            .ticket-qr {
                background: white !important;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
@endpush

@section('content')
    <div class="container ticket-container">

        <div class="ticket-card shadow-lg">

            <div class="ticket-header text-center">
                <h3 class="fw-bold mb-1">TIX BIOSKOP</h3>
                <span class="fw-semibold">E-TICKET</span>
            </div>

            <div class="p-4">

                <div class="text-center mb-4">
                    <span class="badge bg-success mb-2">PEMBAYARAN LUNAS</span>
                    <div class="ticket-label">KODE BOOKING</div>
                    <div class="ticket-code text-warning">
                        {{ $booking->booking_code }}
                    </div>

                    <div class="mt-3">
                        <div class="ticket-qr">
                            <img src="{{ $qrCodeDataUri }}" alt="QR Code E-Ticket">
                        </div>

                        <p class="small text-secondary mt-2 mb-0">
                            QR Code E-Ticket
                        </p>
                    </div>
                </div>

                <hr class="border-secondary">

                <div class="mb-3">
                    <div class="ticket-label">Judul Film</div>
                    <div class="ticket-value fs-5">
                        {{ $booking->schedule->film->title }}
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="ticket-label">Studio</div>
                        <div class="ticket-value">
                            {{ $booking->schedule->studio->name }}
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="ticket-label">Waktu Tayang</div>
                        <div class="ticket-value">
                            {{ $booking->schedule->show_time->format('d M Y, H:i') }} WIB
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="ticket-label">Nomor Kursi</div>
                    <div class="ticket-value text-warning fs-5">
                        @if ($booking->bookingDetails->isNotEmpty())
                            {{ $booking->bookingDetails->pluck('seat.seat_number')->filter()->implode(', ') }}
                        @else
                            {{ implode(', ', $booking->seats ?? []) }}
                        @endif
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="ticket-label">Jumlah Tiket</div>
                        <div class="ticket-value">
                            {{ $booking->total_tickets }} Tiket
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="ticket-label">Total Pembayaran</div>
                        <div class="ticket-value text-warning">
                            Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <hr class="border-secondary">

                <div class="text-center">
                    <p class="small text-secondary mb-0">
                        Tunjukkan E-Ticket dan kode booking ini kepada petugas
                        sebelum memasuki studio.
                    </p>
                </div>

            </div>
        </div>

        <div class="d-flex gap-2 mt-3 no-print">
            <button onclick="window.print()" class="btn btn-warning fw-bold flex-fill">
                <i class="bi bi-printer"></i> Cetak Tiket
            </button>

            <a href="{{ route('history.index') }}" class="btn btn-outline-light flex-fill">
                Kembali
            </a>
        </div>

    </div>
@endsection
