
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
        ========================================== */

        #toast-container {
            position: fixed;
            top: 0;
            right: 0;
            z-index: 999999;
            width: 390px;
            max-width: calc(100% - 20px);
            padding: 5px;
            pointer-events: none;
        }

        .modern-toast {
            position: relative;
            display: flex;
            align-items: center;
            gap: 16px;

            width: 100%;
            min-height: 117px;

            padding: 20px 24px;
            margin-bottom: 12px;

            background: #111827;
            border-left: 4px solid #00d26a;
            border-radius: 13px;

            box-shadow: 0 10px 35px rgba(0, 0, 0, .35);

            animation: toastSlideIn .4s ease forwards;

            overflow: hidden;
            pointer-events: auto;
        }

        /* Error */
        .modern-toast.error {
            border-left-color: #ff4545;
        }

        /* Warning */
        .modern-toast.warning {
            border-left-color: #ffc629;
        }

        /* Info */
        .modern-toast.info {
            border-left-color: #3b82f6;
        }


        /* ICON */
        .toast-icon {
            width: 40px;
            height: 40px;
            min-width: 40px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 50%;

            background: #00c853;
            color: #061b10;

            font-size: 23px;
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


        /* CONTENT */
        .toast-content {
            flex: 1;
            min-width: 0;
            padding-right: 15px;
        }

        .toast-title {
            color: #fff;
            font-size: 23px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .toast-message {
            color: #cbd5e1;
            font-size: 13px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }


        /* CLOSE BUTTON */
        .toast-close {
            position: absolute;
            top: 50%;
            right: 19px;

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


        /* ANIMATION */
        .toast-hide {
            animation: toastSlideOut .3s ease forwards;
        }

        @keyframes toastSlideIn {
            from {
                opacity: 0;
                transform: translateX(35px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes toastSlideOut {
            to {
                opacity: 0;
                transform: translateX(35px);
            }
        }


        /* RESPONSIVE */
        @media (max-width: 480px) {
            #toast-container {
                width: 100%;
            }

            .modern-toast {
                min-height: 100px;
                padding: 16px;
            }

            .toast-title {
                font-size: 19px;
            }

            .toast-message {
                font-size: 12px;
            }
        }

    </style>

    @stack('styles')

</head>

<body>

    {{-- ==========================================
         TOAST NOTIFICATION CONTAINER
    ========================================== --}}

   <div id="toast-container" class="toast-container"></div>

    {{-- NOTIFIKASI DARI SESSION LARAVEL --}}
    @if (session('toast'))
        <div id="server-toast"
            data-type="{{ session('toast.type') }}"
            data-message="{{ session('toast.message') }}"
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
