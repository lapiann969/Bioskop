@extends('layouts.customer')

@push('styles')
    <style>
        .checkout-container {
            max-width: 600px;
            padding-top: 120px;
            padding-bottom: 40px;
        }

        /* Area tempat komponen pembayaran Xendit ditampilkan */
        #xendit-payment-container {
            color: #212529;
            background: #fff;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
    </style>
@endpush

@section('content')
    <div class="container checkout-container">

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="card bg-black text-white border-secondary shadow">

            <div class="card-header border-secondary d-flex justify-content-between align-items-center py-3">
                <span class="fw-bold text-warning fs-5">
                    Detail Pemesanan
                </span>

                @if ($booking->status === 'Paid')
                    <span class="badge bg-success fs-6">
                        LUNAS (E-TICKET)
                    </span>
                @else
                    <span class="badge bg-warning text-dark fs-6">
                        MENUNGGU PEMBAYARAN
                    </span>
                @endif
            </div>

            <div class="card-body p-4"
                @if (
                    $booking->status === 'Pending' &&
                        $booking->payment?->payment_method === 'simulation_qr' &&
                        $booking->payment->payment_url) data-payment-status-url="{{ route('bookings.payment-status', $booking) }}" @endif>

                <small class="text-secondary d-block">Kode Booking</small>

                <h4 class="fw-bold text-warning mb-3">
                    {{ $booking->booking_code }}
                </h4>

                <hr class="border-secondary">

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Film</span>
                    <span class="fw-bold text-end">
                        {{ $booking->schedule->film->title }}
                    </span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Studio</span>
                    <span>{{ $booking->schedule->studio->name }}</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Jadwal</span>
                    <span>
                        {{ \Carbon\Carbon::parse($booking->schedule->show_time)->format('d M Y, H:i') }} WIB
                    </span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">
                        Kursi ({{ $booking->total_tickets }} Tiket)
                    </span>

                    <span class="fw-bold text-warning">
                      {{ collect($booking->seats ?? [])->map(fn ($id) => $booking->seat_names->get((int) $id))->filter()->implode(', ') ?: '-' }}
                    </span>
                </div>

                <hr class="border-secondary">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fs-5">Total Bayar</span>

                    <span class="fs-4 fw-bold text-warning">
                        Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                    </span>
                </div>


                {{-- PEMBAYARAN SIMULASI --}}
                @if ($booking->status === 'Pending' && $booking->payment?->payment_method === 'simulation_qr')

                    {{-- BELUM MEMILIH KANAL PEMBAYARAN --}}
                    @if (!$booking->payment->payment_channel)
                        <h5 class="fw-bold text-warning mb-3">
                            Pilih Metode Pembayaran
                        </h5>

                        <p class="text-secondary small">
                            Silakan pilih kanal pembayaran yang tersedia.
                        </p>

                        @if ($componentsSdkKey)
                            <div data-xendit-checkout data-sdk-key="{{ $componentsSdkKey }}">

                                <form action="{{ route('checkout.payment-channel', $booking->booking_code) }}"
                                    method="POST" id="xendit-channel-form">

                                    @csrf

                                    {{-- Komponen Channel Picker asli dari Xendit --}}
                                    <div id="xendit-payment-container" class="mb-3"></div>

                                    {{-- Menampung channelCode dari SDK --}}
                                    <input type="hidden" name="payment_channel" id="xendit-payment-channel">

                                    <p id="xendit-payment-message" class="text-secondary small mb-3">
                                        Silakan pilih metode pembayaran.
                                    </p>

                                    <button type="submit" id="xendit-continue-button"
                                        class="btn btn-warning w-100 fw-bold py-2" disabled>
                                        Lanjutkan Pembayaran
                                        <i class="bi bi-arrow-right"></i>
                                    </button>

                                </form>
                            </div>
                        @else
                            <div class="alert alert-warning">
                                Sesi pembayaran belum tersedia.
                                Silakan muat ulang halaman atau buat booking baru.
                            </div>
                        @endif

                        {{-- SUDAH MEMILIH KANAL PEMBAYARAN --}}
                    @else
                        <div class="text-center">
                            <h5 class="fw-bold text-warning mb-3">
                                Pembayaran Simulasi QR
                            </h5>

                            <p class="text-white">
                                Metode:
                                <strong>{{ strtoupper($booking->payment->payment_channel) }}</strong>
                            </p>

                            @if ($qrCodeDataUri)
                                <div class="bg-white p-3 rounded d-inline-block mb-3">
                                    <img src="{{ $qrCodeDataUri }}" alt="QR Pembayaran Simulasi"
                                        style="width: 250px; max-width: 100%;">
                                </div>

                                <p class="text-white-50 small">
                                    Scan QR menggunakan HP untuk membuka website pembayaran simulasi.
                                </p>

                                <p class="text-warning fw-bold">
                                    Batas pembayaran:
                                    {{ $booking->payment->bridge_expires_at->format('d M Y, H:i') }}
                                    WIB
                                </p>

                                <div class="alert alert-info text-start">
                                    <strong>Perhatian:</strong>
                                    Ini merupakan simulasi pembayaran untuk pengujian aplikasi.
                                    Tidak ada uang yang ditransfer.
                                </div>
                            @else
                                <div class="alert alert-warning">
                                    QR pembayaran sudah kedaluwarsa atau tidak tersedia.
                                </div>

                                <form action="{{ route('checkout.payment-channel', $booking->booking_code) }}"
                                    method="POST">
                                    @csrf
                                    <input type="hidden" name="payment_channel"
                                        value="{{ $booking->payment->payment_channel }}">

                                    <button type="submit" class="btn btn-warning w-100 fw-bold">
                                        Buat Ulang QR Pembayaran
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    {{-- BOOKING LAMA DENGAN INVOICE XENDIT --}}
                @elseif ($booking->status === 'Pending' && $booking->xendit_invoice_url)
                    <a href="{{ $booking->xendit_invoice_url }}" class="btn btn-warning w-100 fw-bold fs-5 py-2">
                        Bayar Sekarang via Xendit
                        <i class="bi bi-arrow-right"></i>
                    </a>

                    {{-- BOOKING SUDAH LUNAS --}}
                @elseif ($booking->status === 'Paid')
                    <a href="{{ route('tickets.show', $booking) }}" class="btn btn-warning fw-bold w-100 mb-3">
                        <i class="bi bi-ticket-perforated-fill"></i>
                        Lihat E-Ticket
                    </a>

                    <div class="alert alert-dark border-success text-center mb-3">
                        Tunjukkan kode
                        <strong>{{ $booking->booking_code }}</strong>
                        di pintu masuk studio.
                    </div>

                    <a href="{{ route('customer.dashboard') }}" class="btn btn-outline-light w-100">
                        Kembali ke Beranda
                    </a>
                @endif

            </div>
        </div>
    </div>
@endsection
