<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — Pengelolaan ASRI</title>
<link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="stylesheet" href="{{ asset('css/kelola.css') }}">
</head>
<body class="auth-body">
  <div class="auth-blob auth-b1"></div>
  <div class="auth-blob auth-b2"></div>

  <main class="auth-card">
    <div class="auth-brand">
      <img src="{{ asset('img/logo.png') }}" alt="Mitratani Dua Tujuh">
      <div>
        <span class="auth-eyebrow">PT Mitratani Dua Tujuh</span>
        <h1>Login ASRI</h1>
      </div>
    </div>

    <p class="auth-sub">Masuk untuk mengelola divisi, menambah modul baru, dan memperbarui status implementasi ASRI.</p>

    @if($errors->any())
      <div class="alert alert-error" role="alert">
        {{ $errors->first() }}
      </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="auth-form">
      @csrf
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="admin@asri.id" required autofocus autocomplete="username">
      </div>

      <div class="field">
        <label for="password">Kata Sandi</label>
        <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
      </div>

      <label class="check">
        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
        <span>Ingat sesi login saya</span>
      </label>

      <button type="submit" class="kbtn kbtn-primary kbtn-full">Masuk ke Pengelolaan</button>
    </form>

    <div class="auth-foot">
      <a href="{{ route('asri') }}">← Kembali ke Paparan ASRI</a>
    </div>
  </main>
</body>
</html>
