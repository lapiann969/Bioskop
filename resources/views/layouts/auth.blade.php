<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Autentikasi') - TIX Bioskop</title>

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    {{-- Google Fonts --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    {{-- JavaScript Vite saja, tidak memuat app.css --}}
    @vite('resources/js/app.js')

    <style>
        * {
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 15% 20%, rgba(250, 204, 21, .12), transparent 35%),
                radial-gradient(circle at 85% 80%, rgba(234, 179, 8, .10), transparent 35%),
                #0b0c10;
            color: #fff;
        }

        .auth-wrapper {
            min-height: calc(100vh - 70px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 85px 15px 24px;
        }

        .auth-card {
            width: 100%;
            max-width: 420px;
            background: #15161c;
            border: 1px solid #292a33;
            border-radius: 16px;
            padding: 26px 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .35);
        }

        .auth-card-register {
            max-width: 440px;
            padding: 23px 30px;
        }

        .auth-card .auth-label {
            margin-bottom: 5px;
            font-size: 14px;
        }

        .auth-card .auth-input {
            padding: 10px 12px;
            font-size: 14px;
        }

        .auth-card .auth-button {
            padding: 11px;
            font-size: 14px;
        }

        @media (max-width: 480px) {

            .auth-card,
            .auth-card-register {
                padding: 24px 20px;
            }

            .auth-wrapper {
                padding: 85px 15px 24px;
            }
        }

        .auth-logo {
            color: #facc15;
            font-size: 25px;
            font-weight: 900;
            letter-spacing: 1px;
            text-decoration: none;
        }

        .auth-logo span {
            color: #ffffff;
        }

        .auth-logo:hover {
            color: #fde047;
        }

        .auth-subtitle {
            color: #a1a1aa;
            font-size: 14px;
        }

        .auth-label {
            color: #e4e4e7;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .auth-input {
            background: #202127;
            border: 1px solid #383943;
            color: #fff;
            border-radius: 10px;
            padding: 12px 14px;
        }

        .auth-input:focus {
            background: #202127;
            color: #fff;
            border-color: #facc15;
            box-shadow: 0 0 0 3px rgba(250, 204, 21, .15);
        }

        .auth-input::placeholder {
            color: #71717a;
        }

        .auth-input.is-invalid {
            border-color: #dc3545;
        }

        .auth-input:-webkit-autofill,
        .auth-input:-webkit-autofill:hover,
        .auth-input:-webkit-autofill:focus {
            -webkit-text-fill-color: #fff;
            box-shadow: 0 0 0 1000px #202127 inset;
        }

        .auth-button {
            background: #facc15;
            color: #111;
            border: none;
            border-radius: 10px;
            padding: 13px;
            font-weight: 800;
            letter-spacing: .5px;
            transition: .2s;
        }

        .auth-button:hover {
            background: #eab308;
            color: #111;
            transform: translateY(-1px);
        }

        .auth-link {
            color: #facc15;
            text-decoration: none;
            font-weight: 700;
        }

        .auth-link:hover {
            color: #fde047;
        }

        .auth-muted {
            color: #a1a1aa;
            font-size: 14px;
        }

        .auth-divider {
            border-color: #34343d;
            margin: 25px 0;
        }

        .password-toggle {
            background: #202127;
            color: #a1a1aa;
            border: 1px solid #383943;
            border-left: none;
        }

        .password-toggle:hover {
            color: #facc15;
            background: #292a33;
        }

        .form-check-input {
            background-color: #202127;
            border-color: #555;
        }

        .form-check-input:checked {
            background-color: #facc15;
            border-color: #facc15;
        }

        .form-check-label {
            color: #a1a1aa;
            font-size: 14px;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 28px 22px;
            }
        }


        /* ==========================================
   MODERN TOAST NOTIFICATION
   POSISI TENGAH ATAS
========================================== */

        #toast-container {
            position: fixed !important;
            top: 20px !important;
            left: 50% !important;
            right: auto !important;
            transform: translateX(-50%) !important;
            z-index: 999999;
            width: 440px;
            max-width: calc(100% - 30px);
            padding: 0;
            pointer-events: none;
        }

        .modern-toast {
            position: relative;
            display: flex;
            align-items: center;
            gap: 14px;
            width: 100%;
            min-height: 72px;
            padding: 12px 42px 12px 16px;
            margin-bottom: 12px;
            background: #15161c;
            border-left: 4px solid #00d26a;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, .3);
            animation: toastSlideIn .4s ease forwards;
            overflow: hidden;
            pointer-events: auto;
        }

        .modern-toast.error {
            border-left-color: #ff4545;
        }

        .modern-toast.warning {
            border-left-color: #ffc629;
        }

        .modern-toast.info {
            border-left-color: #3b82f6;
        }

        .toast-icon {
            width: 32px;
            height: 32px;
            min-width: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #00c853;
            color: #061b10;
            font-size: 19px;
            font-weight: 700;
        }

        .modern-toast.error .toast-icon {
            background: #ff4545;
            color: white;
        }

        .modern-toast.warning .toast-icon {
            background: #ffc629;
            color: #171717;
        }

        .modern-toast.info .toast-icon {
            background: #3b82f6;
            color: white;
        }

        .toast-content {
            flex: 1;
            min-width: 0;
        }

        .toast-title {
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .toast-message {
            color: #cbd5e1;
            font-size: 12px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .toast-close {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #94a3b8;
            font-size: 19px;
            cursor: pointer;
            transition: .2s;
        }

        .toast-close:hover {
            color: #fff;
        }

        .toast-hide {
            animation: toastSlideOut .3s ease forwards;
        }

        @keyframes toastSlideIn {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes toastSlideOut {
            to {
                opacity: 0;
                transform: translateY(-15px);
            }
        }

        @media (max-width: 480px) {
            #toast-container {
                top: 12px !important;
                width: calc(100% - 24px);
            }

            .modern-toast {
                min-height: 68px;
                padding: 10px 38px 10px 12px;
            }

            .toast-title {
                font-size: 14px;
            }

            .toast-message {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

    {{-- ======================================
         TIX BIOSKOP NOTIFICATION SYSTEM
    ====================================== --}}

    <div id="toast-container" aria-live="polite" aria-atomic="false"></div>

    {{-- Notifikasi dari Laravel Session --}}
    @if (session('toast'))
        <div id="server-toast" data-message="{{ session('toast.message') }}" data-type="{{ session('toast.type') }}"
            style="display: none;">
        </div>
    @endif

    {{-- NAVBAR --}}
    @include('inc.customer.navbar')

    {{-- KONTEN LOGIN DAN REGISTER --}}
    <main class="auth-wrapper">
        @yield('content')
    </main>

    {{-- Bootstrap JavaScript --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    {{-- Script tambahan halaman --}}
    @stack('scripts')

</body>

</html>
