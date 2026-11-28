<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\Credits;
use App\Services\AnimalAvatar;
use Illuminate\Support\Facades\File;
use App\Services\Engine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RenderVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 14400;
    public bool $failOnTimeout = true;

    public function __construct(public string $videoId, public string $generation) {}

    // Panggil dalam transaksi pada koneksi yang sama dengan database queue.
    public static function enqueue(Video $video, ?array $plan = null): void
    {
        $generation = (string) Str::uuid();
        $video->update(['status' => 'antri', 'payload' => array_merge($video->payload, [
            'status' => 'antri', 'stage' => 'Menunggu antrean', 'generation' => $generation, 'editedPlan' => $plan,
        ])]);
        Bus::dispatch((new self($video->id, $generation))->onConnection('database')->beforeCommit());
    }

    public function handle(Engine $engine): void
    {
        $input = DB::transaction(function () {
            $video = Video::lockForUpdate()->find($this->videoId);
            if (!$video || $video->status !== 'antri' || ($video->payload['generation'] ?? '') !== $this->generation) {
                return null;
            }
            $job = $video->payload;
            $plan = $job['editedPlan'] ?? null;
            unset($job['editedPlan']);
            $job['started'] ??= now()->getTimestampMs();
            $job['phaseStarted'] = now()->getTimestampMs();
            $job['status'] = 'proses';
            $video->update(['status' => 'proses', 'payload' => $job]);
            return ['job' => $job, 'editedPlan' => $plan];
        });
        if (!$input) {
            return;
        }
        $video = Video::findOrFail($this->videoId);
        $job = $video->kind === 'auto'
            ? \App\Services\TemplatePlan::run($video,$input['job'],$input['editedPlan'])
            : \App\Services\IsolatedRender::run($video,$input['job']);
        Video::whereKey($this->videoId)->where('status', 'proses')->update([
            'status' => $job['status'], 'payload' => json_encode($job, JSON_THROW_ON_ERROR),
        ]);
    }

    public function failed(?Throwable $error): void
    {
        DB::transaction(function () {
            $video = Video::lockForUpdate()->find($this->videoId);
            if (!$video || !in_array($video->status, ['antri', 'proses']) || ($video->payload['generation'] ?? '') !== $this->generation) {
                return;
            }
            Credits::refund($video);
            $video->status = 'gagal';
            $video->payload = array_merge($video->payload, [
                'status' => 'gagal', 'stage' => 'Pembuatan gagal', 'finished' => now()->getTimestampMs(),
                'error' => 'Video gagal diproses. Hubungi admin dengan ID '.$video->id.'.',
            ]);
            $video->save();
            if ($video->kind === 'avatar') {
                File::deleteDirectory(AnimalAvatar::directory($video->id));
                File::delete(config('studio.data').'/out/'.$video->id.'.mp4');
            }
        });
    }
}
