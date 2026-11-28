@extends('layout')
@section('title', $register ? 'Daftar' : 'Masuk')
@section('content')
<section class="auth panel"><h1>{{ $register ? 'Buat akun member' : 'Masuk ke studio' }}</h1>
<form method="post" action="{{ $register ? '/register' : '/login' }}">@csrf
@if($register)<label>Nama<input name="name" autocomplete="name" value="{{ old('name') }}" required maxlength="100"></label>@endif
<label>Email<input name="email" type="email" autocomplete="email" value="{{ old('email') }}" required></label>
<label>Kata sandi<input name="password" type="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required @if($register) minlength="10" maxlength="72" @endif></label>
@if($register)<label>Ulangi kata sandi<input name="password_confirmation" type="password" autocomplete="new-password" required></label>@endif
<button class="primary">{{ $register ? 'Buat akun' : 'Masuk' }}</button></form>
<p>{{ $register ? 'Sudah punya akun?' : 'Baru di Studio Animasi?' }} <a href="{{ $register ? '/login' : '/register' }}">{{ $register ? 'Masuk' : 'Daftar sebagai member' }}</a></p></section>
@endsection
