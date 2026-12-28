<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak - ASSISTIN</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-assistin.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <style>
        :root {
            --blue: #1E5EFF;
            --blue-hover: #1d4ed8;
            font: 16px/1.5 Poppins, system-ui, sans-serif;
            color: #0F172A;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #F8F9FE;
        }
        main {
            width: min(100%, 520px);
            background: #fff;
            border: 1px solid #dce0e8;
            border-radius: 20px;
            padding: clamp(28px, 5vw, 44px);
            text-align: center;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }
        .code {
            display: inline-block;
            margin-top: 22px;
            padding: 4px 12px;
            border-radius: 999px;
            background: #EFF5FF;
            color: var(--blue);
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .04em;
        }
        h1 {
            margin: 12px 0 8px;
            font-size: 1.5rem;
            color: #0F172A;
        }
        p {
            margin: 0;
            font-size: .9rem;
            color: #4b5563;
            line-height: 1.6;
        }
        .actions {
            margin-top: 26px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
        .btn-primary, .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border-radius: 10px;
            font-size: .875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-primary {
            background: var(--blue);
            color: #fff;
            border: 0;
        }
        .btn-primary:hover { background: var(--blue-hover); }
        .btn-secondary {
            background: #fff;
            color: #374151;
            border: 1px solid #d1d5db;
        }
        .btn-secondary:hover { background: #f9fafb; }
    </style>
</head>
<body>
    @php
        $homeUrl = auth()->check() ? route(auth()->user()->portalHomeRoute()) : route('login');
        $homeLabel = auth()->check() ? 'Kembali ke Dashboard' : 'Ke Halaman Masuk';
    @endphp
    <main>
        <x-assistin-brand :size="44" />
        <div><span class="code">ERROR 403</span></div>
        <h1>Akses Ditolak</h1>
        <p>Maaf, Anda tidak memiliki izin untuk membuka halaman ini. Pastikan Anda masuk menggunakan akun dengan peran yang sesuai.</p>

        <div class="actions">
            <button type="button" class="btn-secondary" onclick="window.history.back()">← Kembali</button>
            <a href="{{ $homeUrl }}" class="btn-primary">{{ $homeLabel }}</a>
        </div>
    </main>
</body>
</html>
