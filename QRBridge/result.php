<?php

session_start();

$result = $_SESSION['payment_result'] ?? null;

// Hapus hasil dari session setelah diambil.
unset($_SESSION['payment_result']);

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$success = is_array($result)
    && ($result['success'] ?? false) === true;

$message = $result['message']
    ?? 'Hasil pembayaran tidak ditemukan. Silakan periksa kembali transaksi Anda.';

$data = $result['data'] ?? null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hasil Pembayaran - TIX Bioskop</title>

    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <main class="payment-container">

        <header class="header">
            <h1>TIX <span>Bioskop</span></h1>
            <p>Hasil Pembayaran Simulasi</p>
        </header>

        <section class="message <?= $success ? 'success' : 'error' ?>">

            <?php if ($success): ?>

                <h2>Pembayaran Berhasil</h2>

                <p><?= escapeHtml($message) ?></p>

                <?php if (is_array($data)): ?>

                    <div class="detail">
                        <span>Kode Booking</span>
                        <strong>
                            <?= escapeHtml($data['booking_code'] ?? '-') ?>
                        </strong>
                    </div>

                    <div class="detail">
                        <span>Status Pembayaran</span>
                        <strong>
                            <?= escapeHtml($data['payment_status'] ?? '-') ?>
                        </strong>
                    </div>

                    <div class="detail">
                        <span>Status Booking</span>
                        <strong>
                            <?= escapeHtml($data['booking_status'] ?? '-') ?>
                        </strong>
                    </div>

                    <div class="detail">
                        <span>Waktu Konfirmasi</span>
                        <strong>
                            <?= escapeHtml($data['paid_at'] ?? '-') ?>
                        </strong>
                    </div>

                <?php endif; ?>

            <?php else: ?>

                <h2>Konfirmasi Tidak Berhasil</h2>

                <p><?= escapeHtml($message) ?></p>

            <?php endif; ?>

            <a href="index.php" class="back-button">
                Kembali
            </a>

        </section>

        <footer>
            &copy; <?= date('Y') ?> TIX Bioskop
        </footer>

    </main>

</body>
</html>