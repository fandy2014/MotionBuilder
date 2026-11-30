<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Video;
use App\Services\Credits;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController
{
    public function home(Request $r)
    {
        if ($r->user()->is_admin) {
            return redirect()->route('admin');
        }
        $videos = Video::visible($r->user());
        return view('member', ['quota' => Credits::quota($r->user()),
            'counts' => (clone $videos)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'videos' => $videos->latest('created_at')->paginate(15)]);
    }

    public function members(Request $r)
    {
        $search = $r->validate(['q' => 'nullable|string|max:254'])['q'] ?? '';
        $members = User::where('is_admin', false)->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
            $sub->where('email', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%');
        }))->orderBy('email')->paginate(25)->withQueryString();
        return view('members', compact('members', 'search') + ['quotaEnabled' => DB::table('studio_settings')->value('video_quota_enabled')]);
    }

    public function subscribe(Request $r, User $member)
    {
        abort_if($member->is_admin, 422);
        $data = $r->validate(['monthly_limit' => 'required|integer|min:0|max:100000',
            'sub_until' => ['nullable','date_format:Y-m-d', 'required_unless:monthly_limit,0']]);
        $member->update(['monthly_limit' => $data['monthly_limit'], 'sub_until' => $data['monthly_limit'] ? $data['sub_until'] : null]);
        return back()->with('notice', 'Langganan '.$member->email.' diperbarui.');
    }

    public function config(Request $r)
    {
        $data = $r->validate(['videoQuotaEnabled' => 'sometimes|required|boolean',
            'freeLimit' => 'sometimes|required|integer|min:0|max:1000', 'buyText' => 'nullable|string|max:300']);
        $fields = [];
        if (isset($data['videoQuotaEnabled'])) {
            $fields['video_quota_enabled'] = $data['videoQuotaEnabled'];
        }
        if (isset($data['freeLimit'])) {
            $fields['free_limit'] = $data['freeLimit'];
        }
        if (array_key_exists('buyText', $data)) {
            $fields['buy_text'] = $data['buyText'] ?? '';
        }
        if ($fields) {
            DB::table('studio_settings')->where('id', 1)->update($fields);
        }
        return ['ok' => true];
    }

    public function stats()
    {
        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now('Asia/Jakarta')->subDays($i)->toDateString();
            $days[$day] = ['day' => $day, 'selesai' => 0, 'gagal' => 0];
        }
        $totals = ['all' => 0, 'ok' => 0, 'failed' => 0, 'tokens' => 0, 'seconds' => 0, 'avgMin' => 0,
            'users' => User::where('is_admin', false)->count()];
        $groups = ['engine' => [], 'provider' => [], 'style' => []];
        $failures = [];
        $top = [];
        $minutes = 0;
        foreach (Video::withTrashed()->where('kind','auto')->whereIn('status', ['selesai','gagal'])->cursor() as $v) {
            $p = $v->payload;
            $finish = $p['finished'] ?? $v->updated_at->getTimestampMs();
            $day = Carbon::createFromTimestampMs($finish, 'Asia/Jakarta')->toDateString();
            if (isset($days[$day])) {
                $days[$day][$v->status]++;
            }
            $ok = $v->status === 'selesai';
            $totals['all']++;
            $totals[$ok ? 'ok' : 'failed']++;
            $totals['tokens'] += array_sum((array) ($p['tokens'] ?? []));
            if ($ok) {
                $totals['seconds'] += $p['duration'] ?? 0;
                $minutes += max(0, $finish - ($p['started'] ?? $p['created'] ?? $finish)) / 60000;
            } else {
                $failures[] = ['id' => $v->id, 'title' => $p['title'] ?? $p['name'] ?? '', 'error' => $p['error'] ?? '',
                    'finished' => $finish, 'engine' => $p['options']['engine'] ?? '', 'provider' => $p['options']['provider'] ?? ''];
                usort($failures, fn ($a,$b) => $b['finished'] <=> $a['finished']);
                $failures = array_slice($failures, 0, 12);
            }
            foreach (array_keys($groups) as $key) {
                $label = $p['options'][$key] ?? '-';
                $groups[$key][$label] = ($groups[$key][$label] ?? 0) + 1;
            }
            if ($v->user_id) {
                $row = $top[$v->user_id] ?? ['videos' => 0, 'failed' => 0, 'last' => 0];
                $row[$ok ? 'videos' : 'failed']++;
                $row['last'] = max($row['last'], $finish);
                $top[$v->user_id] = $row;
            }
        }
        $accounts = User::where('is_admin', false)->whereIn('id', array_keys($top))->get()->keyBy('id');
        $top = collect($top)->filter(fn ($row,$id) => $accounts->has($id))->sortByDesc(fn ($row) => $row['videos'] + $row['failed'])
            ->take(15)->map(fn ($row,$id) => $row + ['name' => $accounts[$id]->name, 'email' => $accounts[$id]->email, 'bonus' => $accounts[$id]->bonus])->values();
        $running = Video::where('status', 'proses')->first();
        $breakdown = function ($counts) {
            arsort($counts);
            return array_map(fn ($k) => [$k, $counts[$k]], array_keys($counts));
        };
        $settings = DB::table('studio_settings')->find(1);
        $totals['avgMin'] = $minutes / max(1, $totals['ok']);
        $today = end($days);
        $totals['today'] = $today['selesai'] + $today['gagal'];
        return ['days' => array_values($days), 'totals' => $totals, 'failures' => $failures, 'top' => $top,
            'byEngine' => $breakdown($groups['engine']), 'byProvider' => $breakdown($groups['provider']), 'byStyle' => $breakdown($groups['style']),
            'queue' => ['running' => $running ? ['id' => $running->id, 'title' => $running->payload['title'] ?? $running->payload['name'], 'stage' => $running->payload['stage']] : null,
                'waiting' => Video::where('status','antri')->count(), 'review' => Video::where('status','review')->count()],
            'config' => ['videoQuotaEnabled' => (bool) $settings->video_quota_enabled,
                'freeLimit' => $settings->free_limit, 'buyText' => $settings->buy_text]];
    }
}
