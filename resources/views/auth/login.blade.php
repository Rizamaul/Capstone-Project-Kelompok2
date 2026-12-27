@php
    $activeRole = old('role', $defaultRole ?? 'mahasiswa');
    if (! in_array($activeRole, ['mahasiswa', 'dosen'], true)) {
        $activeRole = 'mahasiswa';
    }
    $loginError = $errors->first('login') ?: $errors->first('email');
@endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Login Portal - ASSISTIN</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-assistin.svg') }}">
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
  <style>
    :root {
      --blue: #2058b2;
      --pale: #e2edfd;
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

    main {
      background: #fff;
      border: 1px solid #dce0e8;
      border-radius: 16px;
      box-shadow: 0 2px 6px #0001;
      width: min(100%, 640px);
      padding: clamp(24px, 5vw, 46px);
    }

    h1, h2, p { margin: 0; }
    h1 { font-size: 24px; }

    header {
      margin-bottom: 4px;
    }

    header .assistin-brand {
      margin-bottom: 18px;
    }

    header p {
      margin-top: 4px;
      font-size: .86rem;
      color: #4b5563;
    }

    button, input { font: inherit; }
    button { cursor: pointer; }
    a { color: var(--blue); text-decoration: none; }
    a:hover { text-decoration: underline; }

    .roles {
      display: flex;
      gap: 8px;
      padding: 8px;
      margin: 24px 0 20px;
      background: var(--pale);
      border-radius: 8px;
    }

    .roles button {
      flex: 1;
      padding: 10px;
      border: 0;
      border-radius: 6px;
      color: var(--blue);
      background: transparent;
      font-weight: 600;
    }

    .roles [aria-pressed="true"],
    .primary {
      background: var(--blue);
      color: white;
    }

    .alert {
      margin-bottom: 16px;
      padding: 12px 14px;
      border-radius: 8px;
      font-size: .875rem;
    }

    .alert-error {
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: #991b1b;
    }

    .alert-success {
      background: #ecfdf5;
      border: 1px solid #a7f3d0;
      color: #065f46;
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
      padding: 8px 12px;
      border: 1px solid #aaa;
      border-radius: 6px;
      background: #f8f8f8;
      color: var(--ink);
    }

    .field input.is-invalid {
      border-color: #dc2626;
      background: #fff5f5;
    }

    .error-text {
      margin-top: 4px;
      font-size: .8rem;
      color: #dc2626;
    }

    .password {
      display: flex;
      gap: 6px;
    }

    .password input { min-width: 0; }

    .toggle {
      border: 1px solid #c8ccd4;
      border-radius: 6px;
      padding: 0 12px;
      background: #fff;
      color: var(--blue);
      font-size: .8rem;
      white-space: nowrap;
    }

    .options {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px 16px;
      flex-wrap: wrap;
      margin: 14px 0 24px;
      font-size: .86rem;
    }

    .options label {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
    }

    .link {
      border: 0;
      padding: 0;
      background: none;
      color: var(--blue);
    }

    .link:hover { text-decoration: underline; }

    .primary {
      width: 100%;
      padding: 12px 16px;
      border: 0;
      border-radius: 7px;
      font-weight: 600;
    }

    .signup {
      text-align: center;
      margin-top: 18px;
      font-size: .9rem;
    }

    .back-home {
      text-align: center;
      margin-top: 8px;
      font-size: .8rem;
      color: #6b7280;
    }

    :focus-visible {
      outline: 3px solid var(--blue);
      outline-offset: 3px;
    }

    @media (max-width: 480px) {
      main {
        padding: 24px 20px;
      }
    }
  </style>
</head>
<body>
  <main>
    <header>
      <x-assistin-brand :size="44" />

      <h1>Selamat Datang</h1>
      <p id="subtitle">Masuk untuk melanjutkan kegiatan Anda di Portal {{ $activeRole === 'dosen' ? 'Dosen' : 'Mahasiswa' }}.</p>
    </header>

    <div class="roles" role="group" aria-label="Pilih peran">
      <button type="button" data-role="mahasiswa" aria-pressed="{{ $activeRole === 'mahasiswa' ? 'true' : 'false' }}">Mahasiswa</button>
      <button type="button" data-role="dosen" aria-pressed="{{ $activeRole === 'dosen' ? 'true' : 'false' }}">Dosen</button>
    </div>

    @if (session('status'))
      <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->has('role'))
      <div class="alert alert-error" role="alert">{{ $errors->first('role') }}</div>
    @elseif ($loginError)
      <div class="alert alert-error" role="alert">{{ $loginError }}</div>
    @endif

    <form id="login-form" method="POST" action="{{ route('login') }}" novalidate>
      @csrf
      <input type="hidden" id="role-input" name="role" value="{{ $activeRole }}">

      <div class="field">
        <label for="login">Username atau Email</label>
        <input id="login"
               name="login"
               type="text"
               value="{{ old('login') }}"
               autocomplete="username"
               placeholder="Masukkan username atau email"
               class="{{ $loginError ? 'is-invalid' : '' }}"
               required
               autofocus>
        <p class="error-text" id="login-client-error" @if(! $loginError) hidden @endif>{{ $loginError }}</p>
      </div>

      <div class="field">
        <label for="password">Kata Sandi</label>
        <div class="password">
          <input id="password"
                 name="password"
                 type="password"
                 autocomplete="current-password"
                 placeholder="Masukkan kata sandi Anda"
                 class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                 required>
          <button class="toggle" id="toggle" type="button" aria-controls="password" aria-label="Tampilkan kata sandi">Tampilkan</button>
        </div>
        <p class="error-text" id="password-client-error" @if(! $errors->has('password')) hidden @endif>{{ $errors->first('password') }}</p>
      </div>

      <div class="options">
        <label>
          <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
          Ingat Saya di perangkat ini
        </label>
        @if (Route::has('password.request'))
          <a class="link" href="{{ route('password.request') }}">Lupa Kata Sandi?</a>
        @endif
      </div>

      <button class="primary" id="submit" type="submit">
        Masuk ke Portal {{ $activeRole === 'dosen' ? 'Dosen' : 'Mahasiswa' }}
      </button>
    </form>

    <p class="signup">
      Belum Punya Akun Portal?
      <a class="link" id="register-link" href="{{ route('register', ['role' => $activeRole]) }}">Daftar Akun ›</a>
    </p>
  </main>

  <script>
    const $ = id => document.getElementById(id);
    const tabs = [...document.querySelectorAll('[data-role]')];
    const registerBaseUrl = @json(route('register'));
    let role = @json($activeRole);

    const storageKey = () => `portal-login:identifier:${role}`;

    function roleTitle(value) {
      return value === 'dosen' ? 'Dosen' : 'Mahasiswa';
    }

    function applyRole(nextRole, clearOnSwitch = false) {
      role = nextRole === 'dosen' ? 'dosen' : 'mahasiswa';
      $('role-input').value = role;

      tabs.forEach(tab => {
        tab.setAttribute('aria-pressed', tab.dataset.role === role ? 'true' : 'false');
      });

      const label = roleTitle(role);
      $('subtitle').textContent = `Masuk untuk melanjutkan kegiatan Anda di Portal ${label}.`;
      $('submit').textContent = `Masuk ke Portal ${label}`;
      $('register-link').href = `${registerBaseUrl}?role=${encodeURIComponent(role)}`;

      if (clearOnSwitch || !$('login').value) {
        let saved = '';
        try {
          saved = localStorage.getItem(storageKey()) ?? '';
        } catch {}

        if (saved || clearOnSwitch) {
          $('login').value = saved;
          $('remember').checked = Boolean(saved);
        }
      }
    }

    function setPasswordVisibility(visible) {
      $('password').type = visible ? 'text' : 'password';
      $('toggle').textContent = visible ? 'Sembunyikan' : 'Tampilkan';
      $('toggle').setAttribute('aria-label', `${$('toggle').textContent} kata sandi`);
    }

    function setFieldError(inputId, errorId, message) {
      const input = $(inputId);
      const err = $(errorId);
      if (message) {
        input.classList.add('is-invalid');
        err.textContent = message;
        err.hidden = false;
      } else {
        input.classList.remove('is-invalid');
        err.textContent = '';
        err.hidden = true;
      }
    }

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        if (tab.dataset.role !== role) {
          applyRole(tab.dataset.role, true);
        }
      });
    });

    $('toggle').addEventListener('click', () => {
      setPasswordVisibility($('password').type === 'password');
    });

    $('login').addEventListener('input', () => setFieldError('login', 'login-client-error', ''));
    $('password').addEventListener('input', () => setFieldError('password', 'password-client-error', ''));

    $('remember').addEventListener('change', () => {
      if (!$('remember').checked) {
        try {
          localStorage.removeItem(storageKey());
        } catch {}
      }
    });

    $('login-form').addEventListener('submit', (event) => {
      let firstInvalid = null;

      if (!$('login').value.trim()) {
        setFieldError('login', 'login-client-error', 'Username atau email wajib diisi.');
        firstInvalid = firstInvalid || $('login');
      }

      if (!$('password').value) {
        setFieldError('password', 'password-client-error', 'Kata sandi wajib diisi.');
        firstInvalid = firstInvalid || $('password');
      }

      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
        return;
      }

      try {
        if ($('remember').checked) {
          localStorage.setItem(storageKey(), $('login').value.trim());
        } else {
          localStorage.removeItem(storageKey());
        }
      } catch {}
    });

    applyRole(role, false);
  </script>
</body>
</html>
