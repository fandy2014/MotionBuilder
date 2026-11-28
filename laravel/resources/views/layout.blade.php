<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · Studio Animasi</title><link rel="stylesheet" href="/account.css"></head>
<body><a class="skip" href="#utama">Lewati ke konten</a><header><nav aria-label="Navigasi utama"><a class="brand" href="/dashboard">Studio Animasi</a>
@auth
<div><a href="/studio">Studio</a><a href="/dashboard" @if(request()->is('dashboard')) aria-current="page" @endif>Dasbor</a><form action="/logout" method="post">@csrf<button class="link">Keluar</button></form></div>
@endauth
</nav></header>
<main id="utama">
@if(session('notice'))<p role="status" class="notice">{{ session('notice') }}</p>@endif
@if($errors->any())<div role="alert" class="error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@yield('content')
</main></body></html>
