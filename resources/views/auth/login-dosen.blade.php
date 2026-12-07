
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Portal</title>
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

    main, dialog {
      background: #fff;
      border: 1px solid #dce0e8;
      border-radius: 16px;
      box-shadow: 0 2px 6px #0001;
    }

    main {
      width: min(100%, 640px);
      padding: clamp(24px, 5vw, 46px);
    }

    h1, h2, p { margin: 0; }
    h1 { font-size: 24px; }

    header p {
      margin-top: 4px;
      font-size: .86rem;
    }

    button, input { font: inherit; }
    button { cursor: pointer; }

    .roles {
      display: flex;
      gap: 8px;
      padding: 8px;
      margin: 24px 0;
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
    }

    .roles [aria-pressed="true"],
    .primary {
      background: var(--blue);
      color: white;
    }

    .field {
      display: block;
      margin-top: 16px;
      color: var(--blue);
    }

    .field label {
      display: block;
      margin-bottom: 5px;
    }

    .field input {
      width: 100%;
      min-height: 44px;
      padding: 8px 12px;
      border: 1px solid #aaa;
      border-radius: 6px;
      background: #f8f8f8;
    }

    .password {
      display: flex;
      gap: 6px;
    }

    .password input { min-width: 0; }

    .options {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px 16px;
      flex-wrap: wrap;
      margin: 14px 0 24px;
      font-size: .86rem;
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
    }

    .signup {
      text-align: center;
      margin-top: 16px;
      font-size: .9rem;
    }

    dialog {
      width: min(420px, calc(100% - 32px));
      padding: 24px;
    }

    dialog::backdrop { background: #18264166; }
    dialog p { margin: 10px 0 20px; }

    :focus-visible {
      outline: 3px solid var(--blue);
      outline-offset: 3px;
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

        <h1>Selamat Datang</h1>
        <p id="subtitle"></p>
    </header>

    <div class="roles" role="group" aria-label="Pilih peran">
      <button type="button" data-role="Mahasiswa" aria-pressed="true">Mahasiswa</button>
      <button type="button" data-role="Dosen" aria-pressed="false">Dosen</button>
    </div>

    <form id="login">
      <div class="field">
        <label for="username">Username</label>
        <input id="username" autocomplete="username"
          placeholder="Masukkan username Anda" required>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="password">
          <input id="password" type="password"
            autocomplete="current-password"
            placeholder="Masukkan password Anda" required>
          <button class="link" id="toggle" type="button"
            aria-controls="password">Tampilkan</button>
        </div>
      </div>

      <div class="options">
        <label>
          <input type="checkbox" id="remember">
          Ingat Saya di perangkat ini
        </label>
        <button class="link" id="forgot" type="button">
          Lupa Kata Sandi?
        </button>
      </div>

      <button class="primary" id="submit" type="submit"></button>
    </form>

    <p class="signup">
      Belum Punya Akun Portal?
      <button class="link" id="register" type="button">
        Daftar Akun ›
      </button>
    </p>
  </main>

  <dialog id="preview" aria-labelledby="previewTitle"
    aria-describedby="previewBody">
    <h2 id="previewTitle"></h2>
    <p id="previewBody"></p>
    <form method="dialog">
      <button class="primary">Kembali ke Login</button>
    </form>
  </dialog>

  <script>
    const $ = id => document.getElementById(id);
    const tabs = [...document.querySelectorAll('[data-role]')];
    let role = 'Mahasiswa';

    const storageKey = () => `portal-demo:username:${role}`;

    function chooseRole(next) {
      role = next;

      tabs.forEach(tab =>
        tab.setAttribute('aria-pressed', tab.dataset.role === role)
      );

      $('subtitle').textContent =
        `Masuk untuk melanjutkan kegiatan Anda di Portal ${role}.`;

      $('submit').textContent = `Masuk ke Portal ${role}`;

      let saved = '';

      try {
        saved = localStorage.getItem(storageKey()) ?? '';
      } catch {}

      $('username').value = saved;
      $('remember').checked = Boolean(saved);
      $('password').value = '';

      setPasswordVisibility(false);
    }

    function setPasswordVisibility(visible) {
      $('password').type = visible ? 'text' : 'password';
      $('toggle').textContent =
        visible ? 'Sembunyikan' : 'Tampilkan';
    }

    function showPreview(title, detail) {
      $('previewTitle').textContent = title;
      $('previewBody').textContent = detail;
      $('preview').showModal();
    }

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        if (tab.dataset.role !== role) {
          chooseRole(tab.dataset.role);
        }
      });
    });

    $('toggle').addEventListener('click', () => {
      setPasswordVisibility($('password').type === 'password');
    });

    $('remember').addEventListener('change', () => {
      if (!$('remember').checked) {
        try {
          localStorage.removeItem(storageKey());
        } catch {}
      }
    });

    $('login').addEventListener('submit', event => {
      event.preventDefault();

      try {
        if ($('remember').checked) {
          localStorage.setItem(
            storageKey(),
            $('username').value.trim()
          );
        } else {
          localStorage.removeItem(storageKey());
        }
      } catch {}

      $('password').value = '';
      setPasswordVisibility(false);

      showPreview(
        `Dashboard ${role}`,
        'Ini pratinjau alur masuk. Akun belum diverifikasi.'
      );
    });

    $('register').addEventListener('click', () =>
      showPreview(
        `Daftar ${role}`,
        'Pendaftaran belum terhubung di prototipe ini.'
      )
    );

    $('forgot').addEventListener('click', () =>
      showPreview(
        'Lupa Kata Sandi?',
        'Pemulihan kata sandi belum terhubung. Tidak ada tautan reset yang dikirim.'
      )
    );

    chooseRole(role);
  </script>
</body>
</html>
