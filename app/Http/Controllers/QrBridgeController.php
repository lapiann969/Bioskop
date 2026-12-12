<?php

namespace App\Http\Controllers;

use App\Models\Seat;
use App\Models\Payment;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class QrBridgeController extends Controller
{
    /**
     * Mengambil detail booking berdasarkan token QR Bridge.
     */
    public function show(string $token): JsonResponse
    {
        if (!preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid.',
            ], 404);
        }

        $payment = Payment::with([
            'booking.schedule.film',
        ])
            ->where('bridge_token_hash', hash('sha256', $token))
            ->where('payment_method', 'simulation_qr')
            ->first();

        if (!$payment || !$payment->booking) {
            return response()->json([
                'success' => false,
                'message' => 'Data pembayaran tidak ditemukan.',
            ], 404);
        }

        if (
            !$payment->bridge_expires_at ||
            $payment->bridge_expires_at->isPast()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Token pembayaran sudah kedaluwarsa.',
            ], 410);
        }

        if (
            $payment->status !== 'Pending' ||
            $payment->booking->status !== 'Pending' ||
            $payment->bridge_paid_at !== null
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran ini sudah tidak dapat diproses.',
            ], 409);
        }

        $booking = $payment->booking;

        $seatIds = collect($booking->seats ?? [])
            ->map(fn($id) => (int) $id);

        $seatNames = Seat::whereIn('id', $seatIds)
            ->pluck('seat_number', 'id');

        $seatNumbers = $seatIds
            ->map(fn($id) => $seatNames->get($id))
            ->filter()
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'booking_code' => $booking->booking_code,
                'film_title' => $booking->schedule?->film?->title,
                'seats' => $seatNumbers,
                'total_tickets' => $booking->total_tickets,
                'total_amount' => (string) $payment->amount,
                'currency' => 'IDR',
                'payment_status' => $payment->status,
                'expires_at' => $payment->bridge_expires_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Mengonfirmasi pembayaran simulasi QR Bridge.
     */
    public function confirm(string $token): JsonResponse
    {
        if (!preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid.',
            ], 404);
        }

        return DB::transaction(function () use ($token) {

            // Kunci data payment agar tidak diproses bersamaan.
            $payment = Payment::where(
                'bridge_token_hash',
                hash('sha256', $token)
            )
                ->where('payment_method', 'simulation_qr')
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pembayaran tidak ditemukan.',
                ], 404);
            }

            // Kunci data booking yang terkait.
            $booking = Booking::whereKey($payment->booking_id)
                ->lockForUpdate()
                ->first();

            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data booking tidak ditemukan.',
                ], 404);
            }

            // Periksa masa berlaku token.
            if (
                !$payment->bridge_expires_at ||
                $payment->bridge_expires_at->isPast()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token pembayaran sudah kedaluwarsa.',
                ], 410);
            }

            // Pastikan belum pernah dikonfirmasi.
            if (
                $payment->status !== 'Pending' ||
                $booking->status !== 'Pending' ||
                $payment->bridge_paid_at !== null
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran sudah diproses atau tidak dapat dilanjutkan.',
                ], 409);
            }

            // Perbarui status pembayaran.
            $payment->status = 'Success';
            $payment->bridge_paid_at = now();
            $payment->save();

            // Perbarui status booking.
            $booking->status = 'Paid';
            $booking->save();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran simulasi berhasil dikonfirmasi.',
                'data' => [
                    'booking_code' => $booking->booking_code,
                    'payment_status' => $payment->status,
                    'booking_status' => $booking->status,
                    'paid_at' => $payment->bridge_paid_at->toIso8601String(),
                ],
            ]);
        });
    }
}
