<?php

namespace App\Http\Controllers;

use App\Jobs\RenderVideo;
use App\Models\User;
use App\Models\Video;
use App\Services\Credits;
use App\Services\Engine;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class VideoController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $videos = Video::visible($user)->latest('created_at')->orderByDesc('id')
            ->limit(max(1, min(100, $request->integer('limit', 60))))->get();
        $rootUsage = Video::withTrashed()->whereIn('id', $videos->pluck('root_id'))->pluck('revisions_used', 'id');
        $pending = Video::whereIn('status', ['antri', 'proses'])->orderByRaw("case when status = 'proses' then 0 else 1 end")
            ->oldest('updated_at')->orderBy('id')->pluck('id')->flip();
        $times = Video::where('status', 'selesai')->latest('updated_at')->limit(10)->get()
            ->map(fn ($v) => (($v->payload['finished'] ?? 0) - ($v->payload['started'] ?? $v->payload['created'] ?? 0)) / 1000)->filter(fn ($s) => $s > 0);
        $avg = round($times->avg() ?: 480);
        return $videos->map(function ($video) use ($user, $rootUsage, $pending, $avg) {
            $data = Arr::except($video->payload, ['project', 'apiKey', 'device', 'ip', 'editedPlan', 'generation', 'legacy', 'episodeRequest', 'splitBatch']);
            $position = $pending->has($video->id) ? $pending[$video->id] + 1 : null;
            return array_merge($data, ['status' => $video->status, 'mine' => $video->user_id == $user->id,
                'canContinueSeries' => $video->kind === 'auto' && $video->status === 'selesai' && $video->user_id == $user->id,
                'queuePos' => $position, 'eta' => $position ? $avg * $position : null, 'avgSec' => $avg,
                'revLimit' => 3, 'revLeft' => $video->kind === 'auto' ? max(0, 3 - ($rootUsage[$video->root_id] ?? 0)) : 0]);
        });
    }

    private static function optionRules(): array
    {
        return ['options' => 'sometimes|array',
            'options.engine' => 'sometimes|in:motlab,remotion', 'options.provider' => 'sometimes|in:codex,claude',
            'options.model' => ['nullable','string','max:80','regex:/^[a-zA-Z0-9._-]+$/'],
            'options.length' => 'sometimes|in:pendek,sedang,panjang', 'options.ratio' => 'sometimes|in:9:16,16:9',
            'options.style' => 'sometimes|in:auto,tech,edukasi,minimalis,koran', 'options.accent' => ['sometimes','regex:/^#[0-9a-fA-F]{6}$/'],
            'options.watermark' => 'nullable|string|max:40', 'options.images' => 'sometimes|array|max:4',
            'options.images.*.url' => 'required|string', 'options.images.*.note' => 'nullable|string|max:200',
            'options.logo' => 'nullable|string', 'options.subtitles' => 'sometimes|boolean', 'options.review' => 'sometimes|boolean',
        ] + self::audioRules();
    }

    public function create(Request $request)
    {
        $data = $request->validate(['prompt' => 'required|string|min:5|max:4000'] + self::optionRules());
        return DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            return ['id' => $this->newAuto($user, $data['prompt'], $data['options'] ?? [])->id];
        });
    }

    public function createSeries(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'requestKey' => ['required', 'string', 'regex:/^[a-f0-9]{32}$/D'],
            'episodes' => 'required|array|list|min:2|max:8', 'episodes.*' => 'required|array:title,prompt',
            'episodes.*.title' => 'required|string|max:100', 'episodes.*.prompt' => 'required|string|min:5|max:4000',
        ] + self::optionRules());
        return DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $ids = Video::withTrashed()->where('user_id', $user->id)->where('payload->splitBatch', $data['requestKey'])
                ->orderBy('payload->series->number')->pluck('id')->all();
            if ($ids) return ['ids' => $ids];
            $seriesId = (string) Str::ulid();
            foreach ($data['episodes'] as $index => $episode) {
                $video = $this->newAuto($user, $episode['prompt'], $data['options'] ?? [], [
                    'name' => $episode['title'], 'splitBatch' => $data['requestKey'],
                    'series' => ['id' => $seriesId, 'name' => $data['name'], 'number' => $index + 1],
                ]);
                $ids[] = $video->id;
            }
            return ['ids' => $ids];
        });
    }

    public function episode(Request $request, string $id)
    {
        $data = $request->validate(['title' => 'required|string|max:100', 'prompt' => 'required|string|min:5|max:4000',
            'requestKey' => ['required', 'regex:/^[a-f0-9]{32}$/D']]);
        return DB::transaction(function () use ($request, $id, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $owned = Video::where('user_id', $user->id)->where('kind', 'auto');
            $source = (clone $owned)->lockForUpdate()->findOrFail($id);
            abort_unless($source->status === 'selesai', 409, 'Pilih video yang sudah selesai.');
            $previous = (clone $owned)->where('payload->series->from', $id)
                ->where('payload->episodeRequest', $data['requestKey'])->first();
            if ($previous) {
                return ['id' => $previous->id, 'number' => $previous->payload['series']['number']];
            }
            $p = $source->payload;
            $seriesId = $p['series']['id'] ?? $source->root_id;
            $latest = (clone $owned)->withTrashed()->where('payload->series->id', $seriesId)
                ->orderByDesc('payload->series->number')->first();
            $sourceTitle = preg_replace('/\s*\(revisi \d+\)$/iu', '', $p['title'] ?? $p['name'] ?? 'Video');
            $series = ['id' => $seriesId, 'name' => $latest->payload['series']['name'] ?? $sourceTitle,
                'number' => ($latest->payload['series']['number'] ?? 1) + 1, 'from' => $source->id];
            $video = $this->newAuto($user, $data['prompt'], $p['options'] ?? [],
                ['name' => $data['title'], 'series' => $series, 'episodeRequest' => $data['requestKey']], true);
            if (!isset($p['series'])) {
                $source->update(['payload' => $p + ['series' => ['id' => $seriesId, 'name' => $series['name'], 'number' => 1]]]);
            }
            return ['id' => $video->id, 'number' => $series['number']];
        });
    }

    private function newAuto(User $user, string $prompt, array $options, array $episode = [], bool $inherited = false): Video
    {
        $defaults = ['engine' => 'remotion', 'provider' => 'claude', 'model' => '', 'length' => 'sedang', 'ratio' => '16:9',
            'style' => 'auto', 'accent' => '#ffd34d', 'watermark' => '', 'logo' => '', 'images' => [], 'review' => false,
            'voice' => 'id-ID-ArdiNeural', 'rate' => '+0%', 'pitch' => '+0Hz', 'music' => 'dokumenter', 'subtitles' => true];
        $o = array_replace($defaults, Arr::only($options, array_keys($defaults)));
        $o['model'] ??= '';
        $o['watermark'] ??= '';
        $o['logo'] ??= '';
        foreach (array_filter(array_merge([$o['logo']], array_column($o['images'], 'url'))) as $url) {
            $available = $inherited
                ? preg_match('~^/media/uploads/(?:u/)?[\w-]+\.(?:png|jpe?g|webp|gif)$~iD', $url)
                    && DB::table('media_assets')->where('user_id', $user->id)->where('path', $url)->exists()
                : str_starts_with($url, '/media/uploads/u/') && MediaController::accessible($user, $url);
            abort_unless($available, 422, 'Aset tidak tersedia di akun ini.');
        }
        $mix = ['musicVolume' => .25, 'narrationVolume' => .6, 'sfxVolume' => .8];
        $job = $episode + ['pipeline' => 'fixed-template', 'name' => mb_substr($prompt, 0, 60), 'prompt' => $prompt,
            'options' => $o + ($inherited ? Arr::only($options, array_keys($mix)) : []) + $mix];
        return self::store($user->id, 'auto', $job, Credits::reserve($user));
    }

    public static function store(?int $owner, string $kind, array $job, ?string $charge = null, ?array $plan = null, ?string $legacy = null): Video
    {
        $id = (string) Str::ulid();
        $video = Video::create(['id' => $id, 'user_id' => $owner, 'kind' => $kind, 'charge' => $charge,
            'legacy_owner' => $legacy, 'root_id' => $job['root'] ?? $id, 'status' => 'antri',
            'payload' => $job + ['id' => $id, 'kind' => $kind, 'progress' => 0, 'log' => [], 'created' => now()->getTimestampMs()]]);
        RenderVideo::enqueue($video, $plan);
        return $video;
    }

    private static function audioRules(): array
    {
        return ['options.voice' => 'nullable|string|max:64', 'options.rate' => ['nullable', 'regex:/^[+-]?[0-9]{1,3}%?$/'],
            'options.pitch' => ['nullable', 'regex:/^[+-]?[0-9]{1,3}(Hz)?$/i'], 'options.music' => 'nullable|in:dokumenter,santai,semangat,dramatis,ceria,0,1',
        ];
    }

    private function edit(Engine $engine, Video $video, ?array $plan, string $note): array
    {
        if (($video->payload['pipeline'] ?? '') === 'fixed-template') {
            $clean = \App\Services\TemplatePlan::clean($plan ?? $video->payload['plan'], count($video->payload['options']['images'] ?? []));
            return ['plan'=>$clean,'full'=>$clean];
        }
        abort_unless(is_file(config('studio.data').'/auto/'.$video->id.'/plan.json'), 422, 'Naskah sumber tidak tersedia.');
        try {
            return $engine->run('edit', ['from' => $video->id, 'plan' => $plan, 'note' => $note,
                'images' => count($video->payload['options']['images'] ?? [])]);
        } catch (\RuntimeException $e) {
            report($e);
            abort(422, 'Naskah tidak valid. Isi minimal satu adegan dengan narasi.');
        }
    }

    public function approve(Request $request, string $id, Engine $engine)
    {
        $video = Video::visible($request->user())->findOrFail($id);
        abort_unless($video->status === 'review', 409, 'Naskah tidak sedang diperiksa.');
        $request->validate(['scenes' => 'required|array|min:1|max:16', 'scenes.*' => 'array']);
        $edit = $this->edit($engine, $video, $request->only('title', 'cover_title', 'scenes'), '');
        return DB::transaction(function () use ($video, $edit) {
            $video = Video::lockForUpdate()->findOrFail($video->id);
            abort_unless($video->status === 'review', 409, 'Naskah sudah diproses.');
            $video->payload = array_merge($video->payload, ['phase' => 'build', 'title' => $edit['plan']['title'], 'plan' => $edit['plan']]);
            RenderVideo::enqueue($video, $edit['full']);
            return ['ok' => true];
        });
    }

    public function revise(Request $request, string $id, Engine $engine)
    {
        $v = Video::visible($request->user())->findOrFail($id);
        abort_unless($v->kind === 'auto' && $v->status === 'selesai', 409, 'Video belum selesai.');
        $data = $request->validate(['note' => 'nullable|string|max:1000', 'plan' => 'nullable|array', 'plan.scenes' => 'sometimes|array|min:1|max:16',
            'options.subtitles' => 'sometimes|boolean'] + self::audioRules());
        $note = $data['note'] ?? '';
        $edit = $this->edit($engine, $v, $data['plan'] ?? null, $note);
        return DB::transaction(function () use ($v, $edit, $data, $note) {
            $root = Video::withTrashed()->lockForUpdate()->findOrFail($v->root_id);
            $v = Video::lockForUpdate()->findOrFail($v->id);
            abort_if($root->revisions_used >= 3, 402, 'Jatah tiga revisi sudah terpakai.');
            $n = $root->revisions_used + 1;
            $root->increment('revisions_used');
            $p = $v->payload;
            $title = preg_replace('/ \(revisi \d+\)$/u', '', $p['title'] ?? $p['name'])." (revisi $n)";
            $edit['full']['title'] = $edit['plan']['title'] = $title;
            $options = array_merge($p['options'], Arr::only($data['options'] ?? [], ['voice','rate','pitch','music','subtitles']), ['review' => false]);
            $child = self::store($v->user_id, 'auto', ['root' => $root->id, 'name' => $title, 'title' => $title, 'revNo' => $n,
                'pipeline'=>'fixed-template', 'revision' => ['from' => $v->id, 'note' => $note, 'engine' => $options['engine']], 'prompt' => $p['prompt'] ?? '',
                'phase' => 'build', 'plan' => $edit['plan'], 'options' => $options] + Arr::only($p, ['series']), 'revision', $edit['full'], $v->legacy_owner);
            return ['id' => $child->id, 'left' => 3 - $n];
        });
    }

    public function destroy(Request $request, string $id)
    {
        DB::transaction(function () use ($request, $id) {
            $v = Video::visible($request->user())->lockForUpdate()->findOrFail($id);
            abort_if(in_array($v->status, ['antri','proses']), 409, 'Video masih dalam antrean.');
            // Revisi dalam antrean dapat memakai berkas induk hingga render selesai.
            if ($v->status === 'review') {
                $v->update(['status' => 'gagal', 'payload' => array_merge($v->payload, [
                    'status' => 'gagal', 'finished' => now()->getTimestampMs(), 'error' => 'Dibatalkan saat memeriksa naskah',
                ])]);
            }
            $v->delete();
        });
        File::delete([config('studio.data')."/out/$id.mp4", config('studio.data')."/out/$id-cover.png"]);
        return ['ok' => true];
    }
}
