<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Akun Portal</title>
  <style>
    :root {
      --blue: #2058b2;
      --pale: #e2edfd;
      --border: #c8ccd4;
      font: 16px/1.5 Poppins, system-ui, sans-serif;
      color: #202538;
    }
    * { box-sizing: border-box; }
    body { margin: 0; background: #f8f9fe; padding: 32px 16px; }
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
    header p { margin: 4px 0 0; font-size: .875rem; }
    button, input { font: inherit; }
    button { cursor: pointer; }
    a { color: var(--blue); }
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
    }
    .roles [aria-pressed="true"], .primary {
      background: var(--blue);
      color: white;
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
    .password { display: flex; gap: 8px; }
    .toggle {
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 0 10px;
      background: white;
      color: var(--blue);
      font-size: .8rem;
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
    }
    .consent input { margin-top: 3px; flex: none; }
    .primary { border: 0; border-radius: 7px; padding: 12px; }
    .primary:disabled { opacity: .65; cursor: default; }
    footer { margin-top: 16px; text-align: center; font-size: .875rem; }
    #status { margin: 0; font-size: .875rem; color: #185b37; }
    @media (max-width: 480px) {
      .contact { grid-template-columns: 1fr; }
    }

    header {
  position: relative;
  padding-right: 150px;
}

.logo-up {
  position: absolute;
  top: 0;
  right: 0;
  width: 110px;
  height: auto;
}
  </style>
</head>
<body>
  <main>
    <header>
    <img src="/images/logo-uper.svg"
       alt="Logo Universitas Pertamina"
       class="logo-up">

        <h1>Daftar Akun Baru</h1>
        <p>Pilih peran Anda untuk memulai pendaftaran dan penyesuaian profil sistem.</p>
    </header>

    <div class="roles" role="group" aria-label="Pilih peran">
      <button type="button" data-role="Mahasiswa" aria-pressed="false">Mahasiswa</button>
      <button type="button" data-role="Dosen" aria-pressed="true">Dosen</button>
    </div>

    <form id="register" method="post">
      <div class="field">
        <label for="username">Username</label>
        <input id="username" autocomplete="username" minlength="8"
               placeholder="Minimal 8 karakter" required>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="password">
          <input id="password" type="password" autocomplete="new-password"
                 minlength="8" placeholder="Minimal 8 karakter" required>
          <button class="toggle" type="button" data-toggle="password"
                  aria-controls="password">Tampilkan</button>
        </div>
      </div>

      <div class="field">
        <label for="confirm">Ulang Password</label>
        <div class="password">
          <input id="confirm" type="password" autocomplete="new-password"
                 minlength="8" placeholder="Ulangi kata sandi" required>
          <button class="toggle" type="button" data-toggle="confirm"
                  aria-controls="confirm">Tampilkan</button>
        </div>
      </div>

      <div class="field">
        <label for="full-name">Nama Lengkap</label>
        <input id="full-name" autocomplete="name"
               placeholder="Masukkan nama lengkap Anda" required>
      </div>

      <div class="field">
        <label id="identity-label" for="identity">NIP</label>
        <input id="identity" inputmode="numeric" pattern="[0-9]+"
               title="Masukkan angka saja" placeholder="Masukkan NIP aktif Anda" required>
      </div>

      <div class="field">
        <label for="program">Program Studi / Jurusan</label>
        <input id="program" placeholder="Masukkan program studi atau jurusan Anda" required>
      </div>

      <div class="contact">
        <div class="field">
          <label for="email">Email</label>
          <input id="email" type="email" autocomplete="email"
                 placeholder="contoh@gmail.com" required>
        </div>
        <div class="field">
          <label for="phone">Nomor WhatsApp</label>
          <input id="phone" type="tel" autocomplete="tel"
                 placeholder="081234567890" required>
        </div>
      </div>

      <label class="consent">
        <input type="checkbox" required>
        <span>Saya menyetujui Ketentuan Layanan dan Kebijakan Privasi ASISTIN serta
          menyatakan data yang saya masukkan adalah sah sesuai yang tertera pada data Universitas.</span>
      </label>

      <button id="submit" class="primary" type="submit" disabled>Daftar Akun Sekarang</button>
      <p id="status" role="status" hidden></p>
    </form>

    <footer>Sudah Punya Akun Portal? <a href="/login-dosen">Masuk Sekarang ›</a></footer>
  </main>

  <script>
    const $ = id => document.getElementById(id);
    const form = $('register');
    const password = $('password');
    const confirm = $('confirm');
    const status = $('status');
    const roles = [...document.querySelectorAll('[data-role]')];
    const toggles = [...document.querySelectorAll('[data-toggle]')];
    let role = 'Dosen';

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

    roles.forEach(button => button.addEventListener('click', () => {
      if (role === button.dataset.role) return;
      role = button.dataset.role;
      roles.forEach(item => item.setAttribute('aria-pressed', item.dataset.role === role));
      $('identity-label').textContent = role === 'Dosen' ? 'NIP' : 'Nomor Induk Mahasiswa (NIM)';
      $('identity').placeholder = role === 'Dosen'
        ? 'Masukkan NIP aktif Anda'
        : 'Masukkan NIM aktif Anda';
      $('identity').value = '';
      status.hidden = true;
    }));

    toggles.forEach(button => {
      setVisibility(button, false);
      button.addEventListener('click', () => {
        setVisibility(button, $(button.dataset.toggle).type === 'password');
      });
    });

    form.addEventListener('input', () => {
      checkPasswords();
      status.hidden = true;
    });

    form.addEventListener('submit', event => {
      event.preventDefault();
      checkPasswords();
      if (!form.reportValidity()) return;

      form.reset();
      checkPasswords();
      toggles.forEach(button => setVisibility(button, false));
      status.hidden = false;
      status.textContent =
        `Formulir ${role} lolos validasi. Ini simulasi; akun tidak dibuat.`;
    });

    $('submit').disabled = false;
  </script>
</body>
</html>
