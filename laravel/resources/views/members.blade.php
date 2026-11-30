@extends('layout')
@section('title', 'Kelola member')
@section('content')
<div class="heading"><div><a href="/admin">← Dashboard admin</a><h1>Kelola member</h1></div></div>
<form class="search" method="get"><label>Cari nama atau email<input name="q" value="{{ $search }}" type="search"></label><button>Cari</button></form>
<section class="panel"><h2>Langganan member</h2><p>{{ $quotaEnabled ? 'Kuota langganan diperbarui setiap awal bulan WIB.' : 'Pembuatan video saat ini tanpa batas untuk semua member. Batas bulanan berlaku saat admin mengaktifkan kuota.' }} Isi 0 untuk menggunakan paket gratis.</p>
@forelse($members as $member)
<article class="member"><div><b>{{ $member->name }}</b><small>{{ $member->email }}</small></div>
<form method="post" action="/admin/members/{{ $member->id }}/subscription">@csrf
<label>Video per bulan<input name="monthly_limit" type="number" min="0" max="100000" value="{{ $member->monthly_limit }}" required></label>
<label>Aktif sampai<input name="sub_until" type="date" value="{{ $member->sub_until?->toDateString() }}"></label><button>Simpan</button></form></article>
@empty<p>Tidak ada member yang ditemukan. Coba cari dengan nama atau alamat email lain.</p>@endforelse
@include('pager', ['page' => $members])</section>@endsection
