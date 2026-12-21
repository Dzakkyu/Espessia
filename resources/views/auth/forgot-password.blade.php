<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lupa Kata Sandi | Espessia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Lilita+One&display=swap" rel="stylesheet">
    <style>
        :root{font-family:Fredoka,sans-serif;background:#fff8f0;color:#0f3b3e}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px}
        .card{width:min(420px,100%);background:#fff;border:1px solid #eadfd3;border-radius:18px;padding:28px}
        h1{font-size:28px;margin:0 0 8px}
        p{color:#526761;line-height:1.6}
        label{display:block;font-weight:700;margin:18px 0 7px}
        input{width:100%;box-sizing:border-box;border:1px solid #e2d3c2;border-radius:9px;padding:12px}
        button,.back{display:inline-block;margin-top:16px;border:0;border-radius:999px;padding:12px 18px;font-weight:700}
        button{background:#0d6a6e;color:#fff}
        .back{color:#0d6a6e;text-decoration:none;margin-right:8px}
        .error{color:#a84439;font-size:13px}
        .status{background:#d5efec;color:#176047;border-radius:8px;padding:10px;margin:12px 0}
    </style>
    <link rel="stylesheet" href="{{ asset('css/espessia-design.css') }}?v=3">
</head>
<body>
<main class="card">
    <h1>Lupa kata sandi</h1>
    <p>Masukkan email akun Anda untuk menerima tautan reset.</p>
    @if(session('status'))<div class="status" role="status" aria-live="polite">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Alamat email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        <a class="back" href="{{ route('login') }}">Kembali</a>
        <button type="submit">Kirim tautan</button>
    </form>
</main>
</body>
</html>
