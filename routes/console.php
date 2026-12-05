<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    DB::transaction(function () {
        $expiredPayments = DB::table('payments')
            ->where('payment_method', 'simulation_qr')
            ->where('status', 'Pending')
            ->whereNotNull('bridge_expires_at')
            ->where('bridge_expires_at', '<=', now())
            ->lockForUpdate()
            ->get();

        foreach ($expiredPayments as $payment) {
            DB::table('payments')
                ->where('id', $payment->id)
                ->where('status', 'Pending')
                ->update([
                    'status' => 'Expired',
                    'updated_at' => now(),
                ]);

            DB::table('bookings')
                ->where('id', $payment->booking_id)
                ->where('status', 'Pending')
                ->update([
                    'status' => 'Cancelled',
                    'updated_at' => now(),
                ]);
        }
    });
})
    ->name('expire-pending-qr-payments')
    ->everyMinute()
    ->withoutOverlapping();
