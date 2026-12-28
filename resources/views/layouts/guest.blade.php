<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Autentikasi') - {{ config('app.name', 'ASSISTIN') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-assistin.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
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
            margin-bottom: 20px;
        }

        .auth-header .assistin-brand {
            margin-bottom: 16px;
        }

        .auth-header p {
            margin-top: 6px;
            font-size: .875rem;
            color: #4b5563;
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

        .field input[readonly] {
            background: #eef2f7;
            border-color: #d1d5db;
            color: #4b5563;
            cursor: not-allowed;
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
            main.auth-card { padding: 22px; }
        }
    </style>
</head>
<body>
    <main class="auth-card">
        {{ $slot }}
    </main>
    <script>
        document.querySelectorAll('form[data-validate-id]').forEach(form => {
            const fields = [...form.querySelectorAll('.field input')];
            fields.forEach(input => {
                input.addEventListener('input', () => {
                    input.style.borderColor = '';
                    const err = input.closest('.field')?.querySelector('.error-text');
                    if (err) { err.textContent = ''; err.hidden = true; }
                });
            });

            form.addEventListener('submit', event => {
                let firstInvalid = null;
                fields.forEach(input => {
                    const err = input.closest('.field')?.querySelector('.error-text');
                    if (!err) return;
                    const val = input.value.trim();
                    let msg = '';

                    if (input.required && !val) {
                        msg = input.type === 'email' ? 'Alamat email wajib diisi.' : 'Kata sandi wajib diisi.';
                    } else if (input.type === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                        msg = 'Format alamat email tidak valid.';
                    } else if (input.minLength > 0 && val.length < input.minLength) {
                        msg = `Minimal ${input.minLength} karakter.`;
                    } else if (input.name === 'password_confirmation') {
                        const mainPw = form.querySelector('input[name="password"]');
                        if (mainPw && input.value !== mainPw.value) {
                            msg = 'Konfirmasi kata sandi tidak cocok.';
                        }
                    }

                    if (msg) {
                        input.style.borderColor = '#dc2626';
                        err.textContent = msg;
                        err.hidden = false;
                        if (!firstInvalid) firstInvalid = input;
                    }
                });

                if (firstInvalid) {
                    event.preventDefault();
                    firstInvalid.focus();
                }
            });
        });
    </script>
</body>
</html>
