@extends('layout')
@section('title', 'Avatar hewan')
@section('content')
<h1>Avatar hewan</h1>
@if($video)
    <h2>{{ $video->payload['name'] }}</h2>
    <p role="status">Status: {{ $video->status }}</p>
    @if($video->status === 'selesai')
        <a href="{{ route('avatar.download', $video->id) }}">Unduh MP4</a>
    @elseif($video->status === 'gagal')
        <p>Video gagal diproses. Kuota yang terpakai telah dikembalikan.</p>
    @else
        <a href="{{ route('avatar.show', $video->id) }}">Perbarui status</a>
    @endif
    <p><a href="{{ route('avatar.create') }}">Kembali ke avatar saya</a></p>
@else
    <p>Unggah video untuk membuat avatar kucing atau anjing. Setiap render memakai satu kuota. Video sumber dihapus setelah pemrosesan.</p>
    <form method="post" action="{{ route('avatar.store') }}" enctype="multipart/form-data">
        @csrf
        <label>Video (MP4, MOV; maks. {{ \App\Services\AnimalAvatar::MAX_SECONDS }} detik, {{ \App\Services\AnimalAvatar::MAX_KIB / 1024 }} MiB)
            <input type="file" name="video" accept="video/mp4,video/quicktime" required></label>
        <label>Hewan <select name="animal"><option value="cat">Kucing</option><option value="dog" @selected(old('animal') === 'dog')>Anjing</option></select></label>
        <label><input type="checkbox" name="consent" value="1" required> Saya berhak menggunakan video ini, memiliki izin dari semua orang yang tampil, dan menyetujui pemrosesan video.</label>
        <button type="submit">Buat avatar</button>
    </form>
    <h2>Avatar saya</h2>
    <ul>@forelse($recent as $item)<li><a href="{{ route('avatar.show', $item->id) }}">{{ $item->payload['name'] }} · {{ $item->status }}</a></li>@empty<li>Belum ada avatar.</li>@endforelse</ul>
@endif
@endsection
