@php
    $activeRole = old('role', $defaultRole ?? 'mahasiswa');
    if (! in_array($activeRole, ['mahasiswa', 'dosen'], true)) {
        $activeRole = 'mahasiswa';
    }
@endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Daftar Akun Portal - ASSISTIN</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-assistin.svg') }}">
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
  <style>
    :root {
      --blue: #2058b2;
      --pale: #e2edfd;
      --border: #c8ccd4;
      font: 16px/1.5 Poppins, system-ui, sans-serif;
      color: #202538;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      background: #f8f9fe;
      padding: 32px 16px;
    }

    main {
      width: min(100%, 660px);
      margin: auto;
      padding: clamp(24px, 5vw, 48px);
      background: white;
      border: 1px solid #dce0e8;
      border-radius: 16px;
      box-shadow: 0 2px 6px #0001;
    }

    h1 { margin: 0; font-size: 1.5rem; }

    header {
      margin-bottom: 4px;
    }

    header .assistin-brand {
      margin-bottom: 18px;
    }

    header p {
      margin: 4px 0 0;
      font-size: .875rem;
      color: #4b5563;
    }

    button, input { font: inherit; }
    button { cursor: pointer; }
    a { color: var(--blue); text-decoration: none; }
    a:hover { text-decoration: underline; }
    :focus-visible { outline: 3px solid var(--blue); outline-offset: 3px; }

    .roles {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      padding: 8px;
      margin: 24px 0;
      background: var(--pale);
      border-radius: 8px;
    }

    .roles button {
      border: 0;
      border-radius: 6px;
      padding: 10px;
      background: transparent;
      color: var(--blue);
      font-weight: 600;
    }

    .roles [aria-pressed="true"], .primary {
      background: var(--blue);
      color: white;
    }

    .alert-error {
      margin-bottom: 16px;
      padding: 12px 14px;
      border-radius: 8px;
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: #991b1b;
      font-size: .875rem;
    }

    form { display: grid; gap: 16px; }
    .field { min-width: 0; }

    .field label {
      display: block;
      margin-bottom: 5px;
      color: var(--blue);
      font-size: .875rem;
      font-weight: 600;
    }

    .field input {
      width: 100%;
      min-width: 0;
      min-height: 44px;
      padding: 9px 12px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: #f8f8f8;
    }

    .field input.is-invalid {
      border-color: #dc2626;
      background: #fff5f5;
    }

    .hint-text {
      margin: 5px 0 0;
      font-size: .78rem;
      color: #6b7280;
    }

    .error-text {
      margin: 4px 0 0;
      font-size: .8rem;
      color: #dc2626;
    }

    .req { color: #dc2626; }

    .password { display: flex; gap: 8px; }

    .toggle {
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 0 10px;
      background: white;
      color: var(--blue);
      font-size: .8rem;
      white-space: nowrap;
    }

    .contact { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

    .consent {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 12px;
      border: 1px solid var(--border);
      border-radius: 8px;
      background: var(--pale);
      font-size: .8rem;
      cursor: pointer;
    }

    .consent input { margin-top: 3px; flex: none; }

    .primary {
      border: 0;
      border-radius: 7px;
      padding: 12px;
      font-weight: 600;
    }

    footer {
      margin-top: 16px;
      text-align: center;
      font-size: .875rem;
    }

    .back-home {
      margin-top: 8px;
      text-align: center;
      font-size: .8rem;
    }

    @media (max-width: 480px) {
      .contact { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <main>
    <header>
      <x-assistin-brand :size="44" />

      <h1>Daftar Akun Baru</h1>
      <p>Pilih peran Anda untuk memulai pendaftaran. Semua kolom bertanda <span class="req">*</span> wajib diisi.</p>
    </header>

    <div class="roles" role="group" aria-label="Pilih peran">
      <button type="button" data-role="mahasiswa" aria-pressed="{{ $activeRole === 'mahasiswa' ? 'true' : 'false' }}">Mahasiswa</button>
      <button type="button" data-role="dosen" aria-pressed="{{ $activeRole === 'dosen' ? 'true' : 'false' }}">Dosen</button>
    </div>

    @if ($errors->any())
      <div class="alert-error" role="alert">
        Mohon periksa kembali isian formulir Anda sebelum melanjutkan pendaftaran.
      </div>
    @endif

    <form id="register" method="POST" action="{{ route('register') }}" novalidate>
      @csrf
      <input type="hidden" id="role-input" name="role" value="{{ $activeRole }}">

      <div class="field">
        <label for="username">Username <span class="req" aria-hidden="true">*</span></label>
        <input id="username"
               name="username"
               value="{{ old('username') }}"
               autocomplete="username"
               minlength="4"
               maxlength="50"
               placeholder="Contoh: rizamaulana"
               class="{{ $errors->has('username') ? 'is-invalid' : '' }}"
               required>
        <p class="hint-text">Minimal 4 karakter (huruf, angka, tanda hubung, atau garis bawah).</p>
        <p class="error-text" id="err-username" @if(! $errors->has('username')) hidden @endif>{{ $errors->first('username') }}</p>
      </div>

      <div class="field">
        <label for="password">Kata Sandi <span class="req" aria-hidden="true">*</span></label>
        <div class="password">
          <input id="password"
                 name="password"
                 type="password"
                 autocomplete="new-password"
                 minlength="8"
                 placeholder="Minimal 8 karakter"
                 class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                 required>
          <button class="toggle" type="button" data-toggle="password" aria-controls="password">Tampilkan</button>
        </div>
        <p class="error-text" id="err-password" @if(! $errors->has('password')) hidden @endif>{{ $errors->first('password') }}</p>
      </div>

      <div class="field">
        <label for="confirm">Ulangi Kata Sandi <span class="req" aria-hidden="true">*</span></label>
        <div class="password">
          <input id="confirm"
                 name="password_confirmation"
                 type="password"
                 autocomplete="new-password"
                 minlength="8"
                 placeholder="Ketik ulang kata sandi"
                 class="{{ $errors->has('password_confirmation') ? 'is-invalid' : '' }}"
                 required>
          <button class="toggle" type="button" data-toggle="confirm" aria-controls="confirm">Tampilkan</button>
        </div>
        <p class="error-text" id="err-confirm" @if(! $errors->has('password_confirmation')) hidden @endif>{{ $errors->first('password_confirmation') }}</p>
      </div>

      <div class="field">
        <label for="full-name">Nama Lengkap <span class="req" aria-hidden="true">*</span></label>
        <input id="full-name"
               name="name"
               value="{{ old('name') }}"
               autocomplete="name"
               placeholder="Masukkan nama lengkap"
               class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
               required>
        <p class="error-text" id="err-name" @if(! $errors->has('name')) hidden @endif>{{ $errors->first('name') }}</p>
      </div>

      <div class="field">
        <label id="identity-label" for="identity">
          {{ $activeRole === 'dosen' ? 'NIP' : 'Nomor Induk Mahasiswa (NIM)' }} <span class="req" aria-hidden="true">*</span>
        </label>
        <input id="identity"
               name="identity_number"
               value="{{ old('identity_number') }}"
               inputmode="numeric"
               pattern="[0-9]+"
               maxlength="30"
               placeholder="{{ $activeRole === 'dosen' ? 'Masukkan NIP aktif' : 'Masukkan NIM aktif' }}"
               class="{{ $errors->has('identity_number') ? 'is-invalid' : '' }}"
               required>
        <p class="error-text" id="err-identity" @if(! $errors->has('identity_number')) hidden @endif>{{ $errors->first('identity_number') }}</p>
      </div>

      <div id="dosen-code-field" class="field" @if($activeRole !== 'dosen') hidden @endif>
        <label for="dosen-code">Kode Registrasi Dosen <span class="req" aria-hidden="true">*</span></label>
        <div class="password">
          <input id="dosen-code"
                 name="dosen_code"
                 type="password"
                 value="{{ old('dosen_code') }}"
                 autocomplete="off"
                 placeholder="Masukkan kode akses dosen"
                 class="{{ $errors->has('dosen_code') ? 'is-invalid' : '' }}"
                 @if($activeRole === 'dosen') required @endif>
          <button class="toggle" type="button" data-toggle="dosen-code" aria-controls="dosen-code">Tampilkan</button>
        </div>
        <p class="hint-text">Khusus Dosen: diperlukan kode akses resmi dari administrator/prodi.</p>
        <p class="error-text" id="err-dosen-code" @if(! $errors->has('dosen_code')) hidden @endif>{{ $errors->first('dosen_code') }}</p>
      </div>

      <div class="contact">
        <div class="field">
          <label for="email">Email <span class="req" aria-hidden="true">*</span></label>
          <input id="email"
                 name="email"
                 type="email"
                 value="{{ old('email') }}"
                 autocomplete="email"
                 placeholder="nama@universitaspertamina.ac.id"
                 class="{{ $errors->has('email') ? 'is-invalid' : '' }}"
                 required>
          <p class="error-text" id="err-email" @if(! $errors->has('email')) hidden @endif>{{ $errors->first('email') }}</p>
        </div>
        <div class="field">
          <label for="phone">Nomor Telepon <span class="req" aria-hidden="true">*</span></label>
          <input id="phone"
                 name="phone"
                 type="tel"
                 inputmode="tel"
                 value="{{ old('phone') }}"
                 autocomplete="tel"
                 minlength="8"
                 maxlength="20"
                 pattern="[0-9+\-\s()]{8,20}"
                 placeholder="081234567890"
                 class="{{ $errors->has('phone') ? 'is-invalid' : '' }}"
                 required>
          <p class="error-text" id="err-phone" @if(! $errors->has('phone')) hidden @endif>{{ $errors->first('phone') }}</p>
        </div>
      </div>

      <div>
        <label class="consent">
          <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms')) required>
          <span>Saya menyetujui <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener noreferrer" style="font-weight: 600; text-decoration: underline;">Ketentuan Layanan</a> dan <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener noreferrer" style="font-weight: 600; text-decoration: underline;">Kebijakan Privasi</a> ASSISTIN serta menyatakan data yang saya masukkan adalah sah sesuai yang tertera pada data Universitas. <span class="req" aria-hidden="true">*</span></span>
        </label>
        <p class="error-text" id="err-terms" @if(! $errors->has('terms')) hidden @endif>{{ $errors->first('terms') }}</p>
      </div>

      <button id="submit" class="primary" type="submit">Daftar Akun Sekarang</button>
    </form>

    <footer>Sudah Punya Akun Portal? <a id="login-link" href="{{ route('login', ['role' => $activeRole]) }}">Masuk Sekarang ›</a></footer>
  </main>

  <script>
    const $ = id => document.getElementById(id);
    const form = $('register');
    const password = $('password');
    const confirm = $('confirm');
    const roles = [...document.querySelectorAll('[data-role]')];
    const toggles = [...document.querySelectorAll('[data-toggle]')];
    const loginBaseUrl = @json(route('login'));
    let role = @json($activeRole);

    function setError(inputId, errorId, message) {
      const input = $(inputId);
      const err = $(errorId);
      if (message) {
        if (input && input.type !== 'checkbox') input.classList.add('is-invalid');
        err.textContent = message;
        err.hidden = false;
      } else {
        if (input && input.type !== 'checkbox') input.classList.remove('is-invalid');
        err.textContent = '';
        err.hidden = true;
      }
    }

    function setVisibility(button, visible) {
      const input = $(button.dataset.toggle);
      input.type = visible ? 'text' : 'password';
      button.textContent = visible ? 'Sembunyikan' : 'Tampilkan';
      const label = input.id === 'confirm'
        ? 'ulangi kata sandi'
        : (input.id === 'dosen-code' ? 'kode registrasi dosen' : 'kata sandi');
      button.setAttribute('aria-label', `${button.textContent} ${label}`);
    }

    function applyRole(nextRole, clearIdentity = false) {
      role = nextRole === 'dosen' ? 'dosen' : 'mahasiswa';
      $('role-input').value = role;

      roles.forEach(item => {
        item.setAttribute('aria-pressed', item.dataset.role === role ? 'true' : 'false');
      });

      const isDosen = role === 'dosen';
      $('identity-label').innerHTML = `${isDosen ? 'NIP' : 'Nomor Induk Mahasiswa (NIM)'} <span class="req" aria-hidden="true">*</span>`;
      $('identity').placeholder = isDosen
        ? 'Masukkan NIP aktif'
        : 'Masukkan NIM aktif';
      $('dosen-code-field').hidden = !isDosen;
      $('dosen-code').required = isDosen;
      if (!isDosen) {
        $('dosen-code').value = '';
        setError('dosen-code', 'err-dosen-code', '');
      }
      $('login-link').href = `${loginBaseUrl}?role=${encodeURIComponent(role)}`;

      if (clearIdentity) {
        $('identity').value = '';
        setError('identity', 'err-identity', '');
      }
    }

    roles.forEach(button => {
      button.addEventListener('click', () => {
        if (role !== button.dataset.role) {
          applyRole(button.dataset.role, true);
        }
      });
    });

    toggles.forEach(button => {
      setVisibility(button, false);
      button.addEventListener('click', () => {
        setVisibility(button, $(button.dataset.toggle).type === 'password');
      });
    });

    const clearBindings = [
      ['username', 'err-username'],
      ['password', 'err-password'],
      ['confirm', 'err-confirm'],
      ['full-name', 'err-name'],
      ['identity', 'err-identity'],
      ['dosen-code', 'err-dosen-code'],
      ['email', 'err-email'],
      ['phone', 'err-phone'],
    ];
    clearBindings.forEach(([inputId, errId]) => {
      $(inputId).addEventListener('input', () => setError(inputId, errId, ''));
    });
    $('terms').addEventListener('change', () => setError('terms', 'err-terms', ''));

    form.addEventListener('submit', (event) => {
      let firstInvalid = null;
      const mark = (inputId, errId, msg) => {
        setError(inputId, errId, msg);
        if (msg && !firstInvalid) firstInvalid = $(inputId);
      };

      const usernameVal = $('username').value.trim();
      if (!usernameVal) {
        mark('username', 'err-username', 'Username wajib diisi.');
      } else if (usernameVal.length < 4) {
        mark('username', 'err-username', 'Username minimal 4 karakter.');
      } else if (!/^[A-Za-z0-9_-]+$/.test(usernameVal)) {
        mark('username', 'err-username', 'Username hanya boleh huruf, angka, tanda hubung, atau garis bawah.');
      }

      if (!password.value) {
        mark('password', 'err-password', 'Kata sandi wajib diisi.');
      } else if (password.value.length < 8) {
        mark('password', 'err-password', 'Kata sandi minimal 8 karakter.');
      }

      if (!confirm.value) {
        mark('confirm', 'err-confirm', 'Ulangi kata sandi wajib diisi.');
      } else if (confirm.value !== password.value) {
        mark('confirm', 'err-confirm', 'Konfirmasi kata sandi tidak cocok.');
      }

      if (!$('full-name').value.trim()) {
        mark('full-name', 'err-name', 'Nama lengkap wajib diisi.');
      }

      const idVal = $('identity').value.trim();
      const idName = role === 'dosen' ? 'NIP' : 'NIM';
      if (!idVal) {
        mark('identity', 'err-identity', `${idName} wajib diisi.`);
      } else if (!/^[0-9]+$/.test(idVal)) {
        mark('identity', 'err-identity', `${idName} hanya boleh berisi angka.`);
      }

      if (role === 'dosen' && !$('dosen-code').value.trim()) {
        mark('dosen-code', 'err-dosen-code', 'Kode registrasi dosen wajib diisi.');
      }

      const emailVal = $('email').value.trim();
      if (!emailVal) {
        mark('email', 'err-email', 'Alamat email wajib diisi.');
      } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
        mark('email', 'err-email', 'Format alamat email tidak valid.');
      }

      const phoneVal = $('phone').value.trim();
      const digitsOnly = phoneVal.replace(/\D/g, '');
      if (!phoneVal) {
        mark('phone', 'err-phone', 'Nomor telepon wajib diisi.');
      } else if (!/^[0-9+\-\s()]+$/.test(phoneVal) || digitsOnly.length < 8 || phoneVal.length > 20) {
        mark('phone', 'err-phone', 'Nomor telepon harus berupa angka yang valid (8–20 karakter, minimal 8 digit).');
      }

      if (!$('terms').checked) {
        mark('terms', 'err-terms', 'Anda harus menyetujui Ketentuan Layanan dan Kebijakan Privasi ASSISTIN.');
      }

      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
      }
    });

    applyRole(role, false);
  </script>
</body>
</html>
