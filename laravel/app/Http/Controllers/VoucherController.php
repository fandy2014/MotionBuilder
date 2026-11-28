<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VoucherController
{
    public function index()
    {
        return DB::table('vouchers as v')->select('v.*')->selectSub(DB::table('redemptions')->selectRaw('count(*)')
            ->whereColumn('code', 'v.code'), 'used')->orderByDesc('created_at')->get()->map(fn ($v) => [
                'code' => $v->code, 'videos' => $v->videos, 'maxUses' => $v->max_uses, 'used' => $v->used,
                'disabled' => (bool) $v->disabled, 'note' => $v->note, 'created' => strtotime($v->created_at) * 1000,
            ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['videos' => 'required|integer|min:1|max:1000', 'maxUses' => 'sometimes|integer|min:1|max:10000',
            'count' => 'sometimes|integer|min:1|max:200', 'prefix' => 'nullable|string|max:8', 'note' => 'nullable|string|max:100']);
        $prefix = preg_replace('/[^A-Z0-9]/', '', Str::upper($d['prefix'] ?? 'VID')) ?: 'VID';
        return DB::transaction(function () use ($d, $prefix) {
            $codes = [];
            while (count($codes) < ($d['count'] ?? 1)) {
                $code = $prefix.'-'.strtoupper(bin2hex(random_bytes(6)));
                if (DB::table('vouchers')->insertOrIgnore(['code' => $code, 'videos' => $d['videos'],
                    'max_uses' => $d['maxUses'] ?? 1, 'note' => $d['note'] ?? '', 'created_at' => now()])) {
                    $codes[] = $code;
                }
            }
            return ['codes' => $codes];
        });
    }

    public function redeem(Request $r)
    {
        $code = Str::upper($r->validate(['code' => 'required|string|max:64'])['code']);
        return DB::transaction(function () use ($code, $r) {
            $v = DB::table('vouchers')->where('code', $code)->lockForUpdate()->first();
            abort_if(!$v || $v->disabled, 404, 'Kode voucher tidak ditemukan.');
            $user = User::lockForUpdate()->findOrFail($r->user()->id);
            $used = DB::table('redemptions')->where('code', $code);
            abort_if((clone $used)->where('owner', 'user:'.$user->id)->exists(), 409, 'Voucher sudah dipakai oleh akun ini.');
            abort_if($used->count() >= $v->max_uses, 409, 'Voucher sudah habis.');
            DB::table('redemptions')->insert(['code' => $code, 'owner' => 'user:'.$user->id]);
            $user->increment('bonus', $v->videos);
            return ['ok' => true, 'added' => $v->videos];
        });
    }

    public function toggle(string $code)
    {
        return DB::transaction(function () use ($code) {
            $q = DB::table('vouchers')->where('code', $code);
            $v = $q->lockForUpdate()->firstOrFail();
            $q->update(['disabled' => !$v->disabled]);
            return ['ok' => true, 'disabled' => !$v->disabled];
        });
    }

    public function destroy(string $code)
    {
        DB::table('vouchers')->where('code', $code)->delete();
        return ['ok' => true];
    }
}
