<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Autentikasi') - {{ config('app.name', 'ASISTIN') }}</title>
    <style>
        :root {
            --blue: #2058b2;
            --pale: #e2edfd;
            --border: #c8ccd4;
            --ink: #222;
            font: 16px/1.5 Poppins, system-ui, sans-serif;
            color: var(--ink);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f8f9fe;
        }

        main.auth-card {
            background: #fff;
            border: 1px solid #dce0e8;
            border-radius: 16px;
            box-shadow: 0 2px 6px #0001;
            width: min(100%, 560px);
            padding: clamp(24px, 5vw, 42px);
        }

        h1, p { margin: 0; }
        h1 { font-size: 1.45rem; color: #111827; }

        .auth-header {
            position: relative;
            padding-right: 125px;
            margin-bottom: 20px;
        }

        .auth-header p {
            margin-top: 6px;
            font-size: .875rem;
            color: #4b5563;
        }

        .logo-up {
            position: absolute;
            top: 0;
            right: 0;
            width: 108px;
            height: auto;
        }

        button, input { font: inherit; }
        button { cursor: pointer; }
        a { color: var(--blue); text-decoration: none; }
        a:hover { text-decoration: underline; }

        .alert {
            margin-bottom: 16px;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: .875rem;
        }

        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .field {
            display: block;
            margin-top: 16px;
            color: var(--blue);
        }

        .field label {
            display: block;
            margin-bottom: 5px;
            font-size: .875rem;
            font-weight: 600;
        }

        .field input {
            width: 100%;
            min-height: 44px;
            padding: 9px 12px;
            border: 1px solid #aaa;
            border-radius: 6px;
            background: #f8f8f8;
            color: var(--ink);
        }

        .error-text {
            margin-top: 4px;
            font-size: .8rem;
            color: #dc2626;
        }

        .primary {
            width: 100%;
            margin-top: 22px;
            padding: 12px 16px;
            border: 0;
            border-radius: 7px;
            background: var(--blue);
            color: #fff;
            font-weight: 600;
        }

        .primary:hover {
            background: #1a4a97;
        }

        .secondary-btn {
            width: 100%;
            margin-top: 10px;
            padding: 10px 16px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: #fff;
            color: #374151;
            font-weight: 600;
        }

        .secondary-btn:hover {
            background: #f9fafb;
        }

        .auth-footer {
            margin-top: 18px;
            text-align: center;
            font-size: .875rem;
        }

        :focus-visible {
            outline: 3px solid var(--blue);
            outline-offset: 3px;
        }

        @media (max-width: 480px) {
            .auth-header { padding-right: 0; }
            .logo-up { position: static; display: block; margin-bottom: 12px; }
        }
    </style>
</head>
<body>
    <main class="auth-card">
        {{ $slot }}
    </main>
</body>
</html>
