<?php

namespace App\Services;

use App\Models\User;
use App\Models\Video;
use Illuminate\Support\Facades\DB;

class Credits
{
    private static function period(): string
    {
        return now('Asia/Jakarta')->format('Y-m');
    }

    public static function quota(User $user): array
    {
        $settings = DB::table('studio_settings')->find(1);
        $subscribed = $user->monthly_limit > 0 && $user->sub_until?->toDateString() >= now('Asia/Jakarta')->toDateString();
        $unlimited = $user->is_admin || !$settings->video_quota_enabled;
        $base = $subscribed ? $user->monthly_limit : $settings->free_limit;
        $baseUsed = $subscribed ? ($user->period_key === self::period() ? $user->period_used : 0) : $user->free_used;
        $bonus = $user->bonus;
        $remaining = max(0, $base - $baseUsed) + max(0, $bonus - $user->bonus_used);
        return ['admin' => $user->is_admin, 'used' => min($base, $baseUsed) + $user->bonus_used,
            'limit' => $unlimited ? null : $base + $bonus, 'free' => $unlimited ? null : $base,
            'bonus' => $bonus, 'remaining' => $unlimited ? null : $remaining,
            'subscribed' => $subscribed, 'buyText' => $settings->buy_text];
    }

    // Pemanggil mengunci baris akun di dalam transaksi yang juga membuat video.
    public static function reserve(User $user): ?string
    {
        $q = self::quota($user);
        if ($q['remaining'] === null) {
            return null;
        }
        abort_if($q['remaining'] <= 0, 402, 'Kuota akun habis. Tukarkan voucher untuk menambah kuota.');
        if ($q['subscribed']) {
            $month = self::period();
            if ($user->period_key !== $month) {
                $user->period_key = $month;
                $user->period_used = 0;
            }
            if ($user->period_used < $user->monthly_limit) {
                $user->period_used++;
                $user->save();
                return 'month:'.$month;
            }
        } elseif ($user->free_used < $q['free']) {
            $user->increment('free_used');
            return 'free';
        }
        $user->increment('bonus_used');
        return 'bonus';
    }

    public static function refund(Video $video): void
    {
        if ($video->charge === 'revision') {
            Video::withTrashed()->whereKey($video->root_id)->where('revisions_used', '>', 0)->decrement('revisions_used');
        } elseif ($video->charge === 'legacy') {
            $device = DB::table('legacy_devices')->where('owner', $video->legacy_owner)->lockForUpdate()->first();
            if ($device && $device->used > 0) {
                DB::table('legacy_devices')->where('owner', $device->owner)->decrement('used');
                if ($device->linked_user) {
                    $account = User::lockForUpdate()->findOrFail($device->linked_user);
                    $column = $account->bonus_used > 0 ? 'bonus_used' : 'free_used';
                    if ($account->$column > 0) {
                        $account->decrement($column);
                    }
                }
            }
        } elseif ($video->charge && $video->user_id) {
            $account = User::whereKey($video->user_id);
            $column = match ($video->charge) {
                'free' => 'free_used',
                'bonus' => 'bonus_used',
                default => 'period_used',
            };
            if ($column === 'period_used') {
                $account->where('period_key', substr($video->charge, 6));
            }
            $account->where($column, '>', 0)->decrement($column);
        }
        $video->charge = null;
    }
}
