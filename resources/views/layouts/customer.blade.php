<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'TIX Bioskop')</title>

    {{-- Vite JavaScript --}}
    @vite('resources/js/app.js')

    {{-- Bootstrap CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Google Fonts --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #080808;
            color: #fff;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

        .section-title {
            color: #ffc629;
            font-weight: 700;
        }

        .movie-card {
            background: #171717;
            border: 1px solid #292929;
            transition: .3s;
        }

        .movie-card:hover {
            transform: translateY(-6px);
            border-color: #ffc629;
        }

        main {
            min-height: 60vh;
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
            color: #fff;
        }

        .modern-toast.warning .toast-icon {
            background: #ffc629;
            color: #171717;
        }

        .modern-toast.info .toast-icon {
            background: #3b82f6;
            color: #fff;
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

    @stack('styles')

    <style>
        @media print {
            @page {
                size: A4;
                margin: 10mm;
            }

            /* Sembunyikan semua bagian layout */
            body>* {
                display: none !important;
            }

            /* Tampilkan hanya area konten utama */
            body>main {
                display: block !important;
                position: static !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Sembunyikan seluruh isi main terlebih dahulu */
            body>main * {
                visibility: hidden !important;
            }

            /* Tampilkan kartu E-Ticket saja */
            body>main .ticket-card,
            body>main .ticket-card * {
                visibility: visible !important;
            }

            /* Atur posisi tiket */
            body>main .ticket-container {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            body>main .ticket-card {
                width: 100% !important;
                margin: 0 !important;
                background: white !important;
                color: black !important;
                border: 2px solid black !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            body>main .ticket-header {
                background: #eab308 !important;
                color: black !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            body>main .ticket-label {
                color: #555 !important;
            }

            body>main .ticket-value,
            body>main .ticket-code {
                color: black !important;
            }

            body>main .no-print {
                display: none !important;
            }
        }
    </style>


</head>

<body>

    {{-- ==========================================
         TOAST NOTIFICATION CONTAINER
    ========================================== --}}

    <div id="toast-container" class="toast-container"></div>

    {{-- NOTIFIKASI DARI SESSION LARAVEL --}}
    @if (session('toast'))
        <div id="server-toast" data-type="{{ session('toast.type') }}" data-message="{{ session('toast.message') }}"
            style="display: none;">
        </div>
    @endif


    {{-- ==========================================
         NAVBAR CUSTOMER
    ========================================== --}}

    @include('inc.customer.navbar')


    {{-- HERO --}}
    @yield('hero')


    {{-- ==========================================
         MAIN CONTENT
    ========================================== --}}

    <main>
        @yield('content')
    </main>


    {{-- FOOTER --}}
    @include('inc.customer.footer')


    {{-- BOOTSTRAP JAVASCRIPT --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    {{-- CUSTOM SCRIPTS --}}
    @stack('scripts')

</body>

</html>
