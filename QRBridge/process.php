<?php

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$token = $_POST['token'] ?? '';

if (
    !is_string($token) ||
    !preg_match('/^[A-Za-z0-9]{64}$/', $token)
) {
    http_response_code(400);
    exit('Token pembayaran tidak valid.');
}

// Kirim permintaan konfirmasi ke Laravel.
$apiUrl = LARAVEL_API_BASE_URL
    . '/qr-bridge/'
    . rawurlencode($token)
    . '/confirm';

$curl = curl_init($apiUrl);

curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS => '{}',
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => API_TIMEOUT,
]);

$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

$result = $response !== false
    ? json_decode($response, true)
    : null;

// Simpan hasil untuk ditampilkan pada halaman hasil.
session_start();

$_SESSION['payment_result'] = [
    'success' => (
        $httpCode === 200 &&
        is_array($result) &&
        ($result['success'] ?? false) === true
    ),
    'message' => $result['message']
        ?? 'Tidak dapat menghubungi server pembayaran.',
    'data' => $result['data'] ?? null,
];

header('Location: result.php');
exit;
