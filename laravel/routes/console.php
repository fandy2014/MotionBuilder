<?php

use App\Models\User;
use App\Models\Video;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

Artisan::command('studio:admin {email}', function () {
    $email = strtolower(trim($this->argument('email')));
    $user = User::where('email', $email)->first();
    if ($user && !$user->is_admin) {
        $this->error('Alamat ini sudah dipakai akun member. Gunakan email admin terpisah.');
        return 1;
    }
    $password = $this->secret($user ? 'Kata sandi baru untuk admin' : 'Kata sandi admin baru');
    Validator::make(compact('email','password'), ['email' => 'required|email|max:254', 'password' => 'required|string|min:12|max:72'])->validate();
    User::updateOrCreate(['email' => $email], ['name' => $user?->name ?? 'Admin Studio', 'is_admin' => true, 'password' => $password]);
    $this->info('Akun admin siap.');
})->purpose('Buat admin atau ubah kata sandi admin');

Artisan::command('studio:link-device {owner : Hash perangkat dari studio:devices} {email}', function () {
    DB::transaction(function () {
        $owner = $this->argument('owner');
        $device = DB::table('legacy_devices')->where('owner', $owner)->lockForUpdate()->firstOrFail();
        $user = User::where('email', strtolower($this->argument('email')))->where('is_admin', false)->lockForUpdate()->firstOrFail();
        if ($device->linked_user == $user->id) {
            return;
        }
        if ($device->linked_user) {
            throw new RuntimeException('Riwayat sudah dikaitkan ke akun lain.');
        }
        $free = DB::table('studio_settings')->value('free_limit');
        $bonusUsed = min($device->bonus, max(0, $device->used - $free));
        $user->free_used += $device->used - $bonusUsed;
        $user->bonus += $device->bonus;
        $user->bonus_used += $bonusUsed;
        $user->save();
        Video::withTrashed()->where('legacy_owner', $owner)->update(['user_id' => $user->id]);
        DB::table('media_assets')->where('legacy_owner', $owner)->update(['user_id' => $user->id]);
        $q = DB::table('redemptions')->where('owner', 'legacy:'.$owner);
        foreach ($q->pluck('code') as $code) {
            $accountOwner = 'user:'.$user->id;
            if (!DB::table('redemptions')->where(['owner' => $accountOwner, 'code' => $code])->exists()) {
                (clone $q)->where('code', $code)->update(['owner' => $accountOwner]);
            }
        }
        DB::table('legacy_devices')->where('owner', $owner)->update(['linked_user' => $user->id]);
    });
    $this->info('Riwayat perangkat telah dikaitkan.');
})->purpose('Kaitkan riwayat perangkat lama ke member terverifikasi');

Artisan::command('studio:devices', function () {
    $rows = DB::table('legacy_devices')->get()->map(fn ($d) => [$d->owner, $d->used, $d->bonus, $d->linked_user ?? '—'])->all();
    $this->table(['SHA-256 vg_dev', 'Terpakai', 'Bonus', 'ID akun'], $rows);
})->purpose('Daftar identitas perangkat yang diimpor');
