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
  <title>Daftar Akun Portal - ASISTIN</title>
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
      position: relative;
      padding-right: 130px;
    }

    header p {
      margin: 4px 0 0;
      font-size: .875rem;
      color: #4b5563;
    }

    .logo-up {
      position: absolute;
      top: 0;
      right: 0;
      width: 110px;
      height: auto;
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

    .error-text {
      margin: 4px 0 0;
      font-size: .8rem;
      color: #dc2626;
    }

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

      header {
        padding-right: 0;
      }

      .logo-up {
        position: static;
        display: block;
        margin-bottom: 12px;
      }
    }
  </style>
</head>
<body>
  <main>
    <header>
      <img src="{{ asset('images/logo-uper.svg') }}"
           alt="Logo Universitas Pertamina"
           class="logo-up">

      <h1>Daftar Akun Baru</h1>
      <p>Pilih peran Anda untuk memulai pendaftaran dan penyesuaian profil sistem.</p>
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

    <form id="register" method="POST" action="{{ route('register') }}">
      @csrf
      <input type="hidden" id="role-input" name="role" value="{{ $activeRole }}">

      <div class="field">
        <label for="username">Username</label>
        <input id="username"
               name="username"
               value="{{ old('username') }}"
               autocomplete="username"
               minlength="4"
               placeholder="Minimal 4 karakter (contoh: rizamaulana)"
               class="{{ $errors->has('username') ? 'is-invalid' : '' }}"
               required>
        @error('username')
          <p class="error-text">{{ $message }}</p>
        @enderror
      </div>

      <div class="field">
        <label for="password">Password</label>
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
        @error('password')
          <p class="error-text">{{ $message }}</p>
        @enderror
      </div>

      <div class="field">
        <label for="confirm">Ulang Password</label>
        <div class="password">
          <input id="confirm"
                 name="password_confirmation"
                 type="password"
                 autocomplete="new-password"
                 minlength="8"
                 placeholder="Ulangi kata sandi"
                 class="{{ $errors->has('password_confirmation') ? 'is-invalid' : '' }}"
                 required>
          <button class="toggle" type="button" data-toggle="confirm" aria-controls="confirm">Tampilkan</button>
        </div>
        @error('password_confirmation')
          <p class="error-text">{{ $message }}</p>
        @enderror
      </div>

      <div class="field">
        <label for="full-name">Nama Lengkap</label>
        <input id="full-name"
               name="name"
               value="{{ old('name') }}"
               autocomplete="name"
               placeholder="Masukkan nama lengkap Anda"
               class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
               required>
        @error('name')
          <p class="error-text">{{ $message }}</p>
        @enderror
      </div>

      <div class="field">
        <label id="identity-label" for="identity">
          {{ $activeRole === 'dosen' ? 'NIP' : 'Nomor Induk Mahasiswa (NIM)' }}
        </label>
        <input id="identity"
               name="identity_number"
               value="{{ old('identity_number') }}"
               inputmode="numeric"
               pattern="[0-9]+"
               title="Masukkan angka saja"
               placeholder="{{ $activeRole === 'dosen' ? 'Masukkan NIP aktif Anda' : 'Masukkan NIM aktif Anda' }}"
               class="{{ $errors->has('identity_number') ? 'is-invalid' : '' }}"
               required>
        @error('identity_number')
          <p class="error-text">{{ $message }}</p>
        @enderror
      </div>

      <div class="contact">
        <div class="field">
          <label for="email">Email (Wajib)</label>
          <input id="email"
                 name="email"
                 type="email"
                 value="{{ old('email') }}"
                 autocomplete="email"
                 placeholder="contoh@universitaspertamina.ac.id"
                 class="{{ $errors->has('email') ? 'is-invalid' : '' }}"
                 required>
          @error('email')
            <p class="error-text">{{ $message }}</p>
          @enderror
        </div>
        <div class="field">
          <label for="phone">Nomor Telepon (Wajib)</label>
          <input id="phone"
                 name="phone"
                 type="tel"
                 value="{{ old('phone') }}"
                 autocomplete="tel"
                 placeholder="081234567890"
                 class="{{ $errors->has('phone') ? 'is-invalid' : '' }}"
                 required>
          @error('phone')
            <p class="error-text">{{ $message }}</p>
          @enderror
        </div>
      </div>

      <div>
        <label class="consent">
          <input type="checkbox" name="terms" value="1" @checked(old('terms')) required>
          <span>Saya menyetujui Ketentuan Layanan dan Kebijakan Privasi ASISTIN serta
            menyatakan data yang saya masukkan adalah sah sesuai yang tertera pada data Universitas.</span>
        </label>
        @error('terms')
          <p class="error-text">{{ $message }}</p>
        @enderror
      </div>

      <button id="submit" class="primary" type="submit">Daftar Akun Sekarang</button>
    </form>

    <footer>Sudah Punya Akun Portal? <a id="login-link" href="{{ route('login', ['role' => $activeRole]) }}">Masuk Sekarang ›</a></footer>
    <p class="back-home"><a href="{{ route('home') }}">← Kembali ke Pilih Ruang Kerja</a></p>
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

    function checkPasswords() {
      confirm.setCustomValidity(
        confirm.value && password.value !== confirm.value
          ? 'Kata sandi tidak cocok.'
          : ''
      );
    }

    function setVisibility(button, visible) {
      const input = $(button.dataset.toggle);
      input.type = visible ? 'text' : 'password';
      button.textContent = visible ? 'Sembunyikan' : 'Tampilkan';
      const label = input.id === 'confirm' ? 'konfirmasi kata sandi' : 'kata sandi';
      button.setAttribute('aria-label', `${button.textContent} ${label}`);
    }

    function applyRole(nextRole, clearIdentity = false) {
      role = nextRole === 'dosen' ? 'dosen' : 'mahasiswa';
      $('role-input').value = role;

      roles.forEach(item => {
        item.setAttribute('aria-pressed', item.dataset.role === role ? 'true' : 'false');
      });

      $('identity-label').textContent = role === 'dosen' ? 'NIP' : 'Nomor Induk Mahasiswa (NIM)';
      $('identity').placeholder = role === 'dosen'
        ? 'Masukkan NIP aktif Anda'
        : 'Masukkan NIM aktif Anda';
      $('login-link').href = `${loginBaseUrl}?role=${encodeURIComponent(role)}`;

      if (clearIdentity) {
        $('identity').value = '';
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

    form.addEventListener('input', checkPasswords);

    applyRole(role, false);
  </script>
</body>
</html>
