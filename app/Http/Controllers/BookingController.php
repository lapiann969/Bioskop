<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Seat;
use App\Models\Schedule;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Client\ConnectionException;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class BookingController extends Controller
{
    // ==========================================
    // 1. MENAMPILKAN DAFTAR BOOKING
    // ==========================================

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

        // Ambil nama kursi berdasarkan ID yang tersimpan di booking.
        $allSeatIds = $bookings
            ->flatMap(fn($booking) => $booking->seats ?? [])
            ->unique()
            ->values();

        $seatNames = Seat::whereIn('id', $allSeatIds)
            ->pluck('seat_number', 'id');

        // Siapkan kode kursi untuk setiap booking.
        foreach ($bookings as $booking) {
            $booking->seat_names = collect($booking->seats ?? [])
                ->map(fn($seatId) => $seatNames[$seatId] ?? null)
                ->filter()
                ->values()
                ->all();
        }

        return view('bookings.index', compact('bookings'))
            ->with('toast', [
                'type' => 'info',
                'message' => 'Riwayat pemesanan berhasil dimuat.'
            ]);
    }

    // ==========================================
    // 2. MENAMPILKAN DETAIL BOOKING
    // ==========================================

    public function show(Booking $booking)
    {
        abort_unless(
            $booking->user_id === Auth::id(),
            403
        );

        $booking->load([
            'schedule.film',
            'schedule.studio',
            'bookingDetails.seat',
            'payment',
        ]);

        return view('bookings.show', compact('booking'));
    }

    // ==========================================
    // 3. MEMBUAT BOOKING DAN PAYMENT SESSION
    // ==========================================


    public function store(Request $request)
    {

        // Validasi data pemesanan kursi.
        $request->validate([
            'schedule_id' => 'required|exists:schedules,id',
            'selected_seats' => 'required|array|min:1',
            'selected_seats.*' => 'required|string|distinct',
        ]);

        // 3. Ambil jadwal dan kursi.
        $schedule = Schedule::with(['film', 'studio'])
            ->findOrFail($request->schedule_id);

        $selectedSeats = $request->selected_seats;

        // Pastikan kursi berasal dari studio pada jadwal yang dipilih.
        $allowedSeatNumbers = [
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
        ];

        $validSeatsQuery = Seat::where('studio_id', $schedule->studio_id)
            ->whereIn('id', $selectedSeats);

        if ($schedule->studio?->name === 'Studio VIP') {
            $validSeatsQuery->whereIn('seat_number', $allowedSeatNumbers);
        }

        if ($validSeatsQuery->count() !== count($selectedSeats)) {
            return back()->with(
                'error',
                'Pilihan kursi tidak valid untuk studio ini. Silakan pilih kembali.'
            );
        }

        // Metode pembayaran simulasi.
        // Kanal pembayaran dipilih nanti di halaman checkout.
        $paymentMethod = 'simulation_qr';


        // 3. Periksa ketersediaan kursi.
        $existingBookings = Booking::where('schedule_id', $schedule->id)
            ->whereIn('status', ['Pending', 'Paid'])
            ->get(['seats']);

        $alreadyBooked = $existingBookings->flatMap(function ($booking) {
            $seats = $booking->seats;

            if (is_string($seats)) {
                $seats = json_decode($seats, true) ?? [];
            }

            return is_array($seats) ? $seats : [];
        })->toArray();

        if (count(array_intersect($selectedSeats, $alreadyBooked)) > 0) {
            return back()->with(
                'error',
                'Maaf, salah satu kursi yang kamu pilih sudah dipesan orang lain.'
            );
        }

        // 4. Hitung total pembayaran dari database.
        $totalTickets = count($selectedSeats);
        $totalPrice = $totalTickets * ($schedule->price ?? 35000);

        $bookingCode = 'BKG-' . strtoupper(Str::random(6));

        // Variabel untuk sesi pembayaran.
        $session = null;

        // 5. Buat Xendit Test Session untuk Channel Picker.
        $secretKey = config('services.xendit.secret_key');
        $origin = config('services.xendit.components_origin');

        if (empty($secretKey) || empty($origin)) {
            return back()->with(
                'error',
                'Konfigurasi Xendit belum tersedia.'
            );
        }

        $customerName = preg_replace(
            '/[^A-Za-z0-9 ]/',
            '',
            trim((string) Auth::user()->name)
        );

        if ($customerName === '') {
            $customerName = 'Customer';
        }

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(30)
                ->post('https://api.xendit.co/sessions', [
                    'reference_id' => $bookingCode,
                    'session_type' => 'PAY',
                    'mode' => 'COMPONENTS',
                    'amount' => (int) $totalPrice,
                    'currency' => 'IDR',
                    'country' => 'ID',

                    'customer' => [
                        'reference_id' => 'USER' . Auth::id()
                            . str_replace('-', '', $bookingCode),
                        'type' => 'INDIVIDUAL',
                        'email' => Auth::user()->email,
                        'individual_detail' => [
                            'given_names' => $customerName,
                        ],
                    ],

                    'description' => 'Tiket ' . $schedule->film->title
                        . ' - Kursi: ' . implode(', ', $selectedSeats),

                    'components_configuration' => [
                        'origins' => [$origin],
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::error('Koneksi ke Xendit gagal: ' . $e->getMessage());

            return back()->with(
                'error',
                'Tidak dapat terhubung ke Xendit. Silakan coba kembali.'
            );
        }

        if (!$response->successful()) {
            Log::error('Gagal membuat Payment Session Xendit', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return back()->with(
                'error',
                'Gagal membuat sesi pembayaran. Silakan coba kembali.'
            );
        }

        $session = $response->json();

        if (
            empty($session['payment_session_id']) ||
            empty($session['components_sdk_key'])
        ) {
            Log::error('Respons Payment Session tidak lengkap.');

            return back()->with(
                'error',
                'Sesi pembayaran tidak lengkap. Silakan coba kembali.'
            );
        }

        // 7. Simpan booking dan payment secara atomik.
        try {
            $booking = DB::transaction(function () use (
                $bookingCode,
                $schedule,
                $selectedSeats,
                $totalTickets,
                $totalPrice,
                $paymentMethod,
                $session
            ) {
                $booking = Booking::create([
                    'booking_code' => $bookingCode,
                    'user_id' => Auth::id(),
                    'schedule_id' => $schedule->id,
                    'seats' => $selectedSeats,
                    'total_tickets' => $totalTickets,
                    'total_price' => $totalPrice,
                    'status' => 'Pending',
                    'xendit_invoice_url' => null,
                ]);
                Payment::create([
                    'booking_id' => $booking->id,
                    'payment_method' => $paymentMethod,

                    // Kanal dipilih nanti di halaman checkout.
                    'payment_channel' => null,

                    'amount' => $totalPrice,

                    // QRBridge belum dibuat.
                    'payment_url' => null,
                    'bridge_token_hash' => null,
                    'bridge_expires_at' => null,
                    'bridge_paid_at' => null,

                    // Tetap mendukung data sesi Xendit.
                    'payment_session_id' =>
                    $session['payment_session_id'] ?? null,

                    'payment_request_id' =>
                    $session['payment_request_id'] ?? null,
                ]);

                return $booking;
            });
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan booking dan payment.', [
                'message' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Gagal menyimpan pemesanan. Silakan coba kembali.'
            );
        }

        // 8. Simpan SDK key untuk Channel Picker.
        session()->put(
            'components_sdk_key_' . $booking->booking_code,
            $session['components_sdk_key']
        );

        // 9. Arahkan ke checkout.
        return redirect()
            ->route('checkout.show', $booking->booking_code);
    }

    public function selectPaymentChannel(Request $request, string $code)
    {
        // Validasi channelCode asli dari Xendit.
        $request->validate([
            'payment_channel' => [
                'required',
                'string',
                'max:255',
                'regex:/\A[A-Za-z0-9_-]+\z/',
            ],
        ]);

        $baseUrl = config('services.qr_bridge.url');

        if (empty($baseUrl)) {
            return back()->with(
                'error',
                'Alamat website QR Bridge belum dikonfigurasi.'
            );
        }

        // Pastikan booking milik pengguna yang login.
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        try {
            $updated = DB::transaction(function () use (
                $booking,
                $request,
                $baseUrl
            ) {
                // Kunci booking agar tidak diproses bersamaan.
                $lockedBooking = Booking::whereKey($booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $payment = Payment::where('booking_id', $lockedBooking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Pembayaran hanya bisa dipilih ketika masih Pending.
                if (
                    $lockedBooking->status !== 'Pending' ||
                    $payment->status !== 'Pending' ||
                    $payment->payment_method !== 'simulation_qr'
                ) {
                    return false;
                }

                // Buat token baru untuk QRBridge.
                $bridgeToken = Str::random(64);

                $bridgeExpiresAt = now()->addMinutes(15);

                $bridgeUrl = rtrim($baseUrl, '/')
                    . '/?token=' . urlencode($bridgeToken);

                // Simpan hash token, bukan token aslinya.
                $payment->update([
                    'payment_channel' => $request->payment_channel,
                    'payment_url' => $bridgeUrl,
                    'bridge_token_hash' => hash('sha256', $bridgeToken),
                    'bridge_expires_at' => $bridgeExpiresAt,
                    'bridge_paid_at' => null,
                ]);

                return true;
            });
        } catch (\Throwable $e) {
            Log::error('Gagal membuat pembayaran QRBridge.', [
                'booking_code' => $code,
                'message' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Gagal membuat pembayaran. Silakan coba kembali.'
            );
        }

        if (!$updated) {
            return back()->with(
                'error',
                'Booking tidak dapat diproses atau pembayaran sudah selesai.'
            );
        }

        return redirect()
            ->route('checkout.show', $code)
            ->with('toast', [
                'type' => 'success',
                'message' => 'Metode pembayaran berhasil dipilih!'
            ]);
    }
    // ==========================================
    // 4. MENAMPILKAN HALAMAN CHECKOUT
    // ==========================================


    public function checkout(string $code)
    {
        $booking = Booking::with([
            'schedule.film',
            'schedule.studio',
            'bookingDetails.seat',
            'payment',
        ])
            ->where('booking_code', $code)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $seatIds = collect($booking->seats ?? [])
            ->map(fn($id) => (int) $id);

        $booking->seat_names = \App\Models\Seat::whereIn('id', $seatIds)
            ->pluck('seat_number', 'id');

        $componentsSdkKey = session(
            'components_sdk_key_' . $booking->booking_code
        );

        Log::info('Xendit Checkout Session Check', [
            'booking_code' => $booking->booking_code,
            'sdk_key_available' => !empty($componentsSdkKey),
        ]);

        // QR pembayaran hanya dibuat untuk Simulasi QR.
        $qrCodeDataUri = null;

        if (
            $booking->status === 'Pending' &&
            $booking->payment?->payment_method === 'simulation_qr' &&
            $booking->payment->payment_url &&
            $booking->payment->bridge_expires_at &&
            $booking->payment->bridge_expires_at->isFuture()
        ) {
            $qrCode = new QrCode(
                data: $booking->payment->payment_url,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: 300,
                margin: 10,
                roundBlockSizeMode: RoundBlockSizeMode::Margin
            );

            $writer = new PngWriter();
            $qrCodeResult = $writer->write($qrCode);

            $qrCodeDataUri = $qrCodeResult->getDataUri();
        }

        return view(
            'customer.checkout.show',
            compact('booking', 'componentsSdkKey', 'qrCodeDataUri')
        );
    }


    // ==========================================
    // CEK STATUS PEMBAYARAN SECARA OTOMATIS
    // ==========================================

    public function paymentStatus(Booking $booking)
    {
        // Pastikan booking milik pengguna yang login.
        abort_unless(
            $booking->user_id === Auth::id(),
            403
        );

        $booking->load('payment');

        return response()->json([
            'booking_status' => $booking->status,
            'payment_status' => $booking->payment?->status,

            'ticket_url' => $booking->status === 'Paid'
                ? route('tickets.show', $booking)
                : null,
        ]);
    }

    // ==========================================
    // 5. REDIRECT SETELAH PEMBAYARAN
    // ==========================================

    public function success($code)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        // Status Paid hanya ditetapkan melalui webhook.
        $message = $booking->status === 'Paid'
            ? 'Pembayaran berhasil! E-Ticket kamu sudah aktif.'
            : 'Terima kasih! Pembayaran sedang menunggu konfirmasi dari Xendit.';

        return redirect()
            ->route('checkout.show', $booking->booking_code)
            ->with('success', $message);
    }

    // ==========================================
    // 6. WEBHOOK XENDIT
    // ==========================================

    public function webhook(Request $request)
    {
        // ==========================================
        // 1. VALIDASI CALLBACK TOKEN
        // ==========================================

        $callbackToken = config('services.xendit.callback_token');

        $receivedToken = $request->header('x-callback-token');

        if (
            empty($callbackToken) ||
            empty($receivedToken) ||
            !hash_equals($callbackToken, $receivedToken)
        ) {
            Log::warning('Webhook Xendit: token tidak valid.');

            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        // ==========================================
        // 2. WEBHOOK PAYMENT SESSION
        // ==========================================

        $event = $request->input('event');

        if ($event === 'payment_session.completed') {

            $data = $request->input('data', []);

            $referenceId = $data['reference_id'] ?? null;

            $sessionId = $data['payment_session_id'] ?? null;

            $sessionStatus = strtoupper($data['status'] ?? '');

            $sessionType = strtoupper($data['session_type'] ?? '');

            $currency = strtoupper($data['currency'] ?? '');

            $amount = $data['amount'] ?? null;

            $paymentId = $data['payment_request_id']
                ?? $data['latest_payment_request_id']
                ?? null;

            // Validasi data penting.
            if (
                !$referenceId ||
                !$sessionId ||
                $sessionStatus !== 'COMPLETED' ||
                $sessionType !== 'PAY' ||
                $currency !== 'IDR' ||
                !is_numeric($amount)
            ) {
                Log::warning(
                    'Webhook Payment Session: data tidak valid.',
                    [
                        'event' => $event,
                        'data' => $data,
                    ]
                );

                return response()->json([
                    'message' => 'Data Payment Session tidak valid.',
                ], 400);
            }

            try {
                DB::transaction(function () use (
                    $referenceId,
                    $sessionId,
                    $amount,
                    $paymentId
                ) {

                    // Cari booking berdasarkan reference ID.
                    $booking = Booking::where(
                        'booking_code',
                        $referenceId
                    )->lockForUpdate()->first();

                    if (!$booking) {
                        throw new \RuntimeException(
                            'Booking tidak ditemukan.'
                        );
                    }

                    // Ambil payment.
                    $payment = Payment::where(
                        'booking_id',
                        $booking->id
                    )->lockForUpdate()->first();

                    if (!$payment) {
                        throw new \RuntimeException(
                            'Data payment tidak ditemukan.'
                        );
                    }

                    // Cocokkan Payment Session ID.
                    if ($payment->payment_session_id !== $sessionId) {
                        throw new \RuntimeException(
                            'Payment Session ID tidak cocok.'
                        );
                    }

                    // Cocokkan nominal pembayaran.
                    if (
                        (float) $amount !== (float) $booking->total_price ||
                        (float) $amount !== (float) $payment->amount
                    ) {
                        throw new \RuntimeException(
                            'Nominal pembayaran tidak cocok.'
                        );
                    }

                    // Hindari pemrosesan pembayaran berulang.
                    if (
                        $booking->status === 'Paid' &&
                        $payment->status === 'Success'
                    ) {
                        return;
                    }

                    // Perbarui status payment.
                    $payment->update([
                        'status' => 'Success',

                        'payment_request_id' =>
                        $paymentId ?? $payment->payment_request_id,
                    ]);

                    // Perbarui status booking.
                    $booking->update([
                        'status' => 'Paid',
                    ]);

                    Log::info(
                        'Payment Session berhasil dikonfirmasi.',
                        [
                            'booking_code' => $booking->booking_code,
                            'payment_session_id' => $sessionId,
                        ]
                    );
                });
            } catch (\Throwable $e) {

                Log::error(
                    'Gagal memproses webhook Payment Session.',
                    [
                        'reference_id' => $referenceId,
                        'error' => $e->getMessage(),
                    ]
                );

                return response()->json([
                    'message' => 'Webhook gagal diproses.',
                ], 500);
            }

            return response()->json([
                'message' => 'Payment Session berhasil diproses.',
            ], 200);
        }

        // ==========================================
        // 3. WEBHOOK INVOICE LAMA
        // ==========================================

        $externalId = $request->input('external_id');

        $paymentStatus = strtoupper(
            $request->input('status', '')
        );

        if (!$externalId) {
            return response()->json([
                'message' => 'External ID tidak ditemukan.',
            ], 400);
        }

        $booking = Booking::where(
            'booking_code',
            $externalId
        )->first();

        if (!$booking) {
            return response()->json([
                'message' => 'Booking tidak ditemukan.',
            ], 404);
        }

        if ($paymentStatus === 'PAID') {

            DB::transaction(function () use ($booking) {

                $lockedBooking = Booking::whereKey($booking->id)
                    ->lockForUpdate()
                    ->first();

                $payment = Payment::where(
                    'booking_id',
                    $lockedBooking->id
                )->lockForUpdate()->first();

                $lockedBooking->update([
                    'status' => 'Paid',
                ]);

                if ($payment) {
                    $payment->update([
                        'status' => 'Success',
                    ]);
                }
            });

            Log::info('Pembayaran invoice berhasil.', [
                'booking_code' => $booking->booking_code,
            ]);
        }

        return response()->json([
            'message' => 'Webhook berhasil diproses.',
        ], 200);
    }
}
