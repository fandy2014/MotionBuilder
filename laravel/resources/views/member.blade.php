@extends('layout')
@section('title', 'Dashboard member')
@section('content')
<div class="heading"><div><p class="eyebrow">Ruang member</p><h1>Ringkasan akun</h1><p class="subtitle">{{ auth()->user()->name }} · Aktivitas produksi video Anda</p></div><a class="primary" href="/studio">Buat video</a></div>
<div class="metrics"><section class="panel quota"><h2>Kuota video</h2>
@if($quota['remaining'] === null)
<strong>Tanpa batas</strong>
@else
<strong>{{ $quota['remaining'] }}</strong><p>tersisa dari {{ $quota['limit'] }} video</p><progress aria-label="Sisa kuota video" value="{{ $quota['remaining'] }}" max="{{ max(1, $quota['limit']) }}"></progress>
@endif
</section>
<section class="panel"><h2>Paket akun</h2><strong>{{ $quota['subscribed'] ? 'Langganan' : 'Gratis' }}</strong>
@if($quota['subscribed'])<p>Aktif sampai {{ auth()->user()->sub_until->format('d/m/Y') }}</p>@endif
@if($quota['free'] !== null)<p>{{ $quota['free'] }} video {{ $quota['subscribed'] ? 'per bulan' : 'gratis per akun' }}</p>@endif</section>
<section class="panel"><h2>Video selesai</h2><strong>{{ $counts['selesai'] ?? 0 }}</strong><p>{{ $counts['antri'] ?? 0 }} mengantre · {{ $counts['proses'] ?? 0 }} diproses · {{ $counts['review'] ?? 0 }} menunggu tinjauan</p></section></div>
<section class="panel"><h2>Riwayat video</h2>
@forelse($videos as $v)
<article><div><b>{{ $v->payload['title'] ?? $v->payload['name'] }}</b><small>{{ $v->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · <span class="state">{{ ['selesai' => 'Selesai', 'proses' => 'Diproses', 'antri' => 'Mengantre', 'review' => 'Menunggu tinjauan'][$v->status] ?? ucfirst($v->status) }}</span></small></div>
@if($v->status === 'selesai' && isset($v->payload['url']))<a href="/media/out/{{ $v->id }}.mp4" download>Unduh MP4</a>@else<a href="/studio">Buka studio</a>@endif</article>
@empty<div class="empty"><b>Belum ada video</b><p>Pilih “Buat video” untuk memulai. Anda bisa mengikuti prosesnya dan mengunduh hasilnya di sini.</p></div>@endforelse
@include('pager', ['page' => $videos])
</section>@endsection
