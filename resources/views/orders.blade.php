<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Riwayat Pesanan | Espessia</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&family=Fredoka:wght@400;500;600;700&family=Lilita+One&display=swap" rel="stylesheet">
<style>
:root{font-family:Fredoka,sans-serif;color:#0f3b3e;background:#fff8f0;--coral:#f2766a;--teal:#0d6a6e;--mint:#d5efec;--muted:#526761;--line:#eadfd3;--paper:#fff}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 90% 0,#f4dfc944,transparent 34rem),#fff8f0}.shell{max-width:1060px;margin:auto;padding:0 26px 80px}.topbar{height:82px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--line)}.brand{font:30px 'Lilita One',sans-serif;color:var(--teal);text-decoration:none;letter-spacing:-1px}.nav{display:flex;align-items:center;gap:22px}.nav a{font-size:14px;color:#315653;text-decoration:none;font-weight:600}.nav a:hover{color:var(--coral)}.logout{display:inline;margin:0}.logout button{border:0;padding:0;background:none;color:#315653;font:600 14px Fredoka,sans-serif;cursor:pointer}.logout button:hover{color:var(--coral)}.intro{padding:42px 0 26px}.eyebrow{color:var(--coral);font-size:13px;font-weight:700;letter-spacing:.07em}.intro h1{font:600 clamp(30px,5vw,42px)/1.15 'Lilita One',sans-serif;letter-spacing:-.025em;margin:8px 0}.intro p{color:var(--muted);margin:0;line-height:1.6}.orders{display:grid;gap:16px}.order{background:var(--paper);border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:0 8px 24px #173e3e0a}.order-head{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:20px 24px;border-bottom:1px solid #f1e9df}.code{font:600 19px Fredoka,sans-serif;margin:0;color:var(--teal);overflow-wrap:anywhere}.date{font:13px 'Courier Prime',monospace;color:var(--muted);margin:5px 0 0}.status{flex:none;border-radius:999px;background:var(--mint);padding:8px 12px;color:#176047;font-size:12px;font-weight:700;text-transform:capitalize}.status.cancelled{background:#fde5e2;color:#a84439}.order-body{padding:20px 24px 22px}.details{display:flex;flex-wrap:wrap;gap:8px 20px;color:#526761;font-size:14px;margin-bottom:16px}.details span{overflow-wrap:anywhere}.items{list-style:none;padding:0;margin:0;border-top:1px dashed var(--line)}.items li{display:flex;justify-content:space-between;gap:18px;padding:12px 0;border-bottom:1px dashed var(--line);font-size:14px;line-height:1.5}.item-name{font-weight:600}.item-extra{display:block;color:var(--muted);font-size:13px;font-weight:400}.item-price{white-space:nowrap;color:#526761;font-family:'Courier Prime',monospace}.total{display:flex;justify-content:space-between;gap:12px;padding-top:16px;font-weight:700}.total span:last-child{color:var(--teal);font-size:18px;font-family:'Courier Prime',monospace}.track{display:flex;gap:8px;flex-wrap:wrap;margin:20px 0 0;padding:0;list-style:none}.track li{background:#f3f3ef;color:#77817b;border-radius:999px;padding:7px 11px;font-size:12px;font-weight:600}.track li.done{background:var(--mint);color:#176047}.empty{padding:44px 28px;text-align:center;background:white;border:1px dashed #dccbb9;border-radius:18px}.empty-mark{width:58px;height:58px;display:grid;place-items:center;margin:0 auto 14px;border-radius:50%;background:#ffe2dc;color:#bb5a48;font-size:25px}.empty h2{font:24px 'Lilita One',sans-serif;margin:0 0 8px}.empty p{color:var(--muted);margin:0 0 20px}.button{display:inline-block;background:var(--teal);color:white;text-decoration:none;border-radius:999px;padding:12px 18px;font-weight:700;font-size:14px}.button:hover{background:#0a5155}.nav a:focus-visible,.logout button:focus-visible,.button:focus-visible{outline:3px solid #f2766a;outline-offset:3px;border-radius:5px}@media(max-width:620px){.shell{padding:0 16px 48px}.topbar{height:auto;min-height:72px;gap:12px}.brand{font-size:26px}.nav{gap:12px}.nav a,.logout button{font-size:12px}.intro{padding:30px 0 20px}.order-head{padding:16px;align-items:flex-start}.order-body{padding:16px}.code{font-size:17px}.status{padding:7px 9px;font-size:11px}.items li{gap:10px;font-size:13px}.track{gap:6px}.track li{font-size:11px;padding:7px 9px}}
</style>
<link rel="stylesheet" href="{{ asset('css/espessia-design.css') }}?v=3">
</head>
<body>
<div class="shell">
<header class="band">
<div class="topbar">
<a class="brand" href="/">ESPESSIA</a>
<nav class="nav" aria-label="Navigasi utama">
<a href="/#builder">Rakit Es Potong</a>
<form class="logout" id="logout" action="/logout" method="post">@csrf<button type="submit">Keluar</button></form>
</nav>
</div>
</header>
<main>
<section class="intro"><span class="eyebrow">PESANAN SAYA</span><h1>Riwayat pesanan</h1><p>Lihat pesanan dan pantau statusnya di sini.</p></section>
<div class="orders">
@forelse($orders as $order)
@php($steps = ['menunggu', 'diproses', 'diantar', 'selesai'])
@php($currentStep = array_search($order->status, $steps, true))
<article class="order">
<header class="order-head"><div><h2 class="code">#{{ $order->order_code }}</h2><p class="date">{{ $order->created_at->format('d M Y, H:i') }}</p></div><span class="status {{ $order->status === 'dibatalkan' ? 'cancelled' : '' }}" role="status" aria-live="polite">{{ $order->status }}</span></header>
<div class="order-body">
<div class="details"><span>{{ $order->delivery_method === 'pickup' ? 'Ambil di titik kumpul' : 'Antar ke rumah' }}</span><span>{{ $order->pickup_point }}</span></div>
<ul class="items">
@foreach($order->items as $item)
<li><span><span class="item-name">{{ $item->quantity }} × {{ $item->product?->flavor_name ?? 'Produk dihapus' }}</span>@if($item->toppings->isNotEmpty())<span class="item-extra">Tambahan: @foreach($item->toppings as $entry){{ $entry->topping?->topping_name ?? 'Tidak tersedia' }}@if(!$loop->last), @endif @endforeach</span>@endif</span><span class="item-price">Rp {{ number_format($item->unit_base_price * $item->quantity, 0, ',', '.') }}</span></li>
@endforeach
</ul>
<div class="total"><span>Total pesanan</span><span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span></div>
@if($order->status !== 'dibatalkan')<ol class="track" aria-label="Tahapan pesanan">@foreach($steps as $index => $step)<li class="{{ $currentStep !== false && $index <= $currentStep ? 'done' : '' }}">{{ ucfirst($step) }}</li>@endforeach</ol>@endif
</div>
</article>
@empty
<section class="empty"><div class="empty-mark" aria-hidden="true">✦</div><h2>Belum ada pesanan</h2><p>Pesanan yang kamu buat akan muncul di sini.</p><a class="button" href="/">Mulai meracik es</a></section>
@endforelse
</div>
@if($orders->hasPages())
<nav class="pagination" aria-label="Paginasi pesanan" style="display:flex;justify-content:center;gap:8px;margin-top:20px">
    {{ $orders->onEachSide(1)->links() }}
</nav>
@endif
</main>
</div>
</body>
</html>
