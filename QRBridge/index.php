<?php

require_once __DIR__ . '/config.php';

$booking = null;
$errorMessage = null;

// Ambil token dari URL.
$token = $_GET['token'] ?? '';

// Validasi format token.
if (!is_string($token) || !preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
    $errorMessage = 'Link pembayaran tidak valid.';
} else {

    // Hubungi API Laravel.
    $apiUrl = LARAVEL_API_BASE_URL
        . '/qr-bridge/'
        . rawurlencode($token);

    $curl = curl_init($apiUrl);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => API_TIMEOUT,
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);

    curl_close($curl);

    if ($response === false) {
        $errorMessage = 'Tidak dapat terhubung ke server pembayaran.';
    } else {
        $result = json_decode($response, true);

        if (
            $httpCode === 200 &&
            is_array($result) &&
            ($result['success'] ?? false) === true &&
            isset($result['data'])
        ) {
            $booking = $result['data'];
        } else {
            $errorMessage = $result['message']
                ?? 'Data pembayaran tidak dapat ditampilkan.';
        }
    }
}

// Fungsi untuk mengamankan teks HTML.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pembayaran Simulasi - TIX Bioskop</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <main class="payment-container">

        <header class="header">
            <h1>TIX <span>Bioskop</span></h1>
            <p>Website Pembayaran Simulasi</p>
        </header>

        <?php if ($errorMessage): ?>

            <section class="message error">
                <h2>Pembayaran Tidak Tersedia</h2>
                <p><?= escapeHtml($errorMessage) ?></p>
            </section>

        <?php elseif ($booking): ?>

            <section class="payment-card">

                <div class="status">
                    PEMBAYARAN MENUNGGU
                </div>

                <h2>Detail Pemesanan</h2>

                <div class="detail">
                    <span>Kode Booking</span>
                    <strong>
                        <?= escapeHtml($booking['booking_code'] ?? '-') ?>
                    </strong>
                </div>

                <div class="detail">
                    <span>Film</span>
                    <strong>
                        <?= escapeHtml($booking['film_title'] ?? '-') ?>
                    </strong>
                </div>

                <div class="detail">
                    <span>Kursi</span>
                    <strong>
                        <?php
                        $seats = $booking['seats'] ?? [];
                        echo escapeHtml(
                            is_array($seats)
                                ? implode(', ', $seats)
                                : '-'
                        );
                        ?>
                    </strong>
                </div>

                <div class="detail">
                    <span>Jumlah Tiket</span>
                    <strong>
                        <?= escapeHtml($booking['total_tickets'] ?? 0) ?>
                    </strong>
                </div>

                <div class="total">
                    <span>Total Pembayaran</span>
                    <strong>
                        Rp <?= number_format(
                                (float) ($booking['total_amount'] ?? 0),
                                0,
                                ',',
                                '.'
                            ) ?>
                    </strong>
                </div>

                <p class="expiry">
                    Batas pembayaran:
                    <?= escapeHtml($booking['expires_at'] ?? '-') ?>
                </p>

                <div class="notice">
                    Ini adalah pembayaran simulasi untuk pengujian
                    aplikasi. Tidak ada uang yang ditransfer.
                </div>

                <form action="process.php" method="POST">
                    <input
                        type="hidden"
                        name="token"
                        value="<?= escapeHtml($token) ?>">

                    <button type="submit" class="confirm-button">
                        Konfirmasi Pembayaran Simulasi
                    </button>
                </form>

                <p class="waiting">
                    Tekan tombol di atas untuk mengonfirmasi pembayaran simulasi.
                </p>

            </section>

        <?php endif; ?>

        <footer>
            &copy; <?= date('Y') ?> TIX Bioskop
        </footer>

    </main>

</body>

</html>