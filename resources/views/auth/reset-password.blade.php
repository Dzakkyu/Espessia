<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Kata Sandi | Espessia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Lilita+One&display=swap" rel="stylesheet">
    <style>
        :root{font-family:Fredoka,sans-serif;background:#fff8f0;color:#0f3b3e}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px}
        .card{width:min(420px,100%);background:#fff;border:1px solid #eadfd3;border-radius:18px;padding:28px}
        h1{font-size:28px;margin:0 0 8px}
        p{color:#526761;line-height:1.6}
        label{display:block;font-weight:700;margin:14px 0 7px}
        input{width:100%;box-sizing:border-box;border:1px solid #e2d3c2;border-radius:9px;padding:12px}
        button{border:0;border-radius:999px;padding:12px 18px;background:#0d6a6e;color:#fff;font-weight:700;margin-top:18px}
        .error{color:#a84439;font-size:13px}
    </style>
    <link rel="stylesheet" href="{{ asset('css/espessia-design.css') }}?v=3">
</head>
<body>
<main class="card">
    <h1>Reset kata sandi</h1>
    @if($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Alamat email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email">
        <label for="password">Kata sandi baru</label>
        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
        <label for="password_confirmation">Konfirmasi kata sandi baru</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
        <button type="submit">Perbarui kata sandi</button>
    </form>
</main>
</body>
</html>
