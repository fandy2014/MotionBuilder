<?php

namespace App\Console\Commands;

use App\Jobs\RenderVideo;
use App\Models\User;
use App\Models\Video;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Finder\Finder;

class ImportLegacy extends Command
{
    protected $signature = 'studio:import {source : Snapshot direktori data lama} {admin : Email admin penanggung jawab} {--dry-run}';
    protected $description = 'Impor riwayat, aset, proyek, voucher, dan kuota dari aplikasi lama';
    private string $source;
    private const MEDIA_DIRS = ['auto','out','jobs','sfx','uploads','tts','legacy'];

    private function read(string $path, array $fallback = []): array
    {
        if (!is_file($path)) {
            return $fallback;
        }
        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    private function id(string $id): string
    {
        if (!preg_match('/^[A-Za-z0-9-]{1,64}$/D', $id)) {
            throw new RuntimeException('ID video atau proyek tidak valid dalam snapshot.');
        }
        return $id;
    }

    private function owner(?string $device): ?string
    {
        return $device ? hash('sha256', $device) : null;
    }

    public function handle(): int
    {
        $this->source = realpath($this->argument('source')) ?: '';
        if (!$this->source || !is_file($this->source.'/config.json') || !is_dir($this->source.'/out')) {
            $this->error('Snapshot harus berisi config.json dan direktori out.');
            return self::FAILURE;
        }
        $admin = User::where('email', strtolower($this->argument('admin')))->where('is_admin', true)->firstOrFail();
        $config = $this->read($this->source.'/config.json');
        $jobs = [];
        foreach ($this->read($this->source.'/jobs.json') as $job) {
            $id = $this->id($job['id']);
            if (isset($jobs[$id])) {
                throw new RuntimeException("ID video $id muncul dua kali pada jobs.json.");
            }
            $jobs[$id] = $job;
        }
        $stats = [];
        if (is_file($this->source.'/stats.jsonl')) {
            foreach (file($this->source.'/stats.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $row = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                $stats[$this->id($row['id'])] = $row;
            }
        }
        // jobs.json hanya menyimpan 100 entri terakhir. MP4 yang masih ada
        // tetap dapat diunduh, sekalipun identitas perangkatnya sudah hilang.
        $recovered = 0;
        foreach (glob($this->source.'/out/*.mp4') as $output) {
            if (is_link($output)) {
                continue;
            }
            $id = $this->id(pathinfo($output, PATHINFO_FILENAME));
            if (isset($jobs[$id])) {
                continue;
            }
            $row = $stats[$id] ?? [];
            $auto = is_file($this->source."/auto/$id/plan.json");
            $job = Arr::only($row, ['admin','device','ip','created','started','finished','duration']);
            $job += ['id' => $id, 'name' => $row['title'] ?? $id, 'kind' => $row['kind'] ?? ($auto ? 'auto' : 'manual'),
                'status' => $row['status'] ?? 'selesai', 'progress' => 1, 'created' => filemtime($output) * 1000,
                'options' => Arr::only($row, ['engine','provider','style']), 'tokens' => ['output' => $row['tokens'] ?? 0]];
            if ($job['status'] === 'selesai') {
                if ($job['kind'] === 'auto') {
                    $job['options']['engine'] = ($job['options']['engine'] ?? null)
                        ?: (is_dir($this->source."/auto/$id/motlab") ? 'motlab' : 'remotion');
                }
                $job['url'] = "/media/out/$id.mp4";
                if (is_file($this->source."/out/$id-cover.png")) {
                    $job['cover'] = "/media/out/$id-cover.png";
                }
                $jobs[$id] = $job;
                $recovered++;
            }
        }
        $usage = $this->read($this->source.'/usage.json');
        $vouchers = $this->read($this->source.'/vouchers.json');
        $projects = [];
        foreach (glob($this->source.'/projects/*.json') as $file) {
            $projects[$this->id(pathinfo($file, PATHINFO_FILENAME))] = $this->read($file);
        }
        foreach ($jobs as $id => $j) {
            $this->id($id);
            $this->id($j['root'] ?? $id);
            if (($j['status'] ?? '') === 'proses') {
                throw new RuntimeException('Ada render berjalan pada snapshot. Selesaikan render sebelum mengambil snapshot akhir.');
            }
            if (($j['status'] ?? '') === 'selesai' && !is_file($this->source."/out/$id.mp4")) {
                throw new RuntimeException("MP4 untuk video selesai $id hilang dari snapshot.");
            }
        }
        $this->info(sprintf('%d video, %d catatan statistik, %d proyek, %d voucher.', count($jobs), count($stats), count($projects), count($vouchers)));
        if ($recovered) {
            $this->info("$recovered video ditemukan kembali di direktori out.");
        }
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        return Cache::lock('studio.legacy.import', 14400)->block(5, function () use ($admin, $config, $jobs, $stats, $usage, $vouchers, $projects) {
            if (DB::table('imports')->where('name','legacy-v1')->exists()) {
                $this->info('Snapshot lama sudah diimpor.');
                return self::SUCCESS;
            }
            $this->copyMedia();
            DB::transaction(function () use ($admin, $config, $jobs, $stats, $usage, $vouchers, $projects) {
                DB::table('imports')->insert(['name' => 'legacy-v1']);
                DB::table('studio_settings')->where('id',1)->update([
                    'free_limit' => $config['freeLimit'] ?? 3, 'buy_text' => $config['buyText'] ?? '',
                    'video_quota_enabled' => ($config['videoQuotaEnabled'] ?? false) === true,
                ]);
                $ipByDevice = [];
                foreach (array_merge(array_values($stats), array_values($jobs)) as $row) {
                    if (!empty($row['device']) && !empty($row['ip'])) {
                        $ipByDevice[$row['device']][] = $row['ip'];
                    }
                }
                $devices = array_unique(array_merge(array_keys($usage['devices'] ?? []), array_keys($usage['bonus'] ?? []), array_keys($ipByDevice)));
                foreach ($vouchers as $code => $v) {
                    DB::table('vouchers')->insert(['code' => $code, 'videos' => $v['videos'], 'max_uses' => $v['maxUses'],
                        'disabled' => $v['disabled'] ?? false, 'note' => $v['note'] ?? '', 'created_at' => Carbon::createFromTimestampMs($v['created'])]);
                    foreach (array_unique($v['usedBy'] ?? []) as $device) {
                        $devices[] = $device;
                        DB::table('redemptions')->insert(['code' => $code, 'owner' => 'legacy:'.$this->owner($device)]);
                    }
                }
                $queued = [];
                foreach ($jobs + $stats as $id => $j) {
                    if (!empty($j['device'])) {
                        $devices[] = $j['device'];
                    }
                    $stat = $stats[$id] ?? [];
                    $archived = !isset($jobs[$id]);
                    $job = $archived ? [
                        'id' => $id, 'name' => $j['title'] ?? $id, 'title' => $j['title'] ?? $id, 'status' => $j['status'],
                        'kind' => $j['kind'] ?? 'manual', 'options' => Arr::only($j, ['engine','provider','style']),
                        'tokens' => ['input' => 0, 'output' => $j['tokens'] ?? 0], 'error' => $j['error'] ?? '',
                    ] : Arr::except($j, ['device','ip','admin','apiKey','quotaCharged']);
                    $job += Arr::only($stat, ['started','created','finished','duration']);
                    $job['kind'] ??= 'manual';
                    $job['log'] ??= [];
                    $job['created'] ??= now()->getTimestampMs();
                    $job['stage'] ??= $job['status'];
                    $owner = empty($j['admin'] ?? $stat['admin'] ?? false) ? $this->owner($j['device'] ?? $stat['device'] ?? null) : null;
                    if ($owner) {
                        $devices[] = $j['device'] ?? $stat['device'];
                    }
                    $account = $owner ? null : $admin->id;
                    if (!$archived && $job['kind'] === 'auto' && empty($job['plan'])) {
                        $plan = $this->read($this->source."/auto/$id/plan.json");
                        if (!empty($plan['scenes'])) {
                            $job['plan'] = ['title' => $plan['title'] ?? '', 'cover_title' => $plan['cover_title'] ?? '',
                                'scenes' => array_map(fn ($s,$i) => ['src' => $i] + Arr::only($s, ['narration','caption_title','caption_sub','visual','ambient','hit','image']), $plan['scenes'], array_keys($plan['scenes']))];
                        }
                    }
                    $root = $job['root'] ?? $id;
                    $charge = null;
                    if ($job['kind'] === 'auto' && in_array($job['status'], ['antri','review'], true)) {
                        if ($root !== $id) {
                            $charge = 'revision';
                        } elseif ($owner && ($j['quotaCharged'] ?? true)) {
                            $charge = 'legacy';
                        }
                    }
                    $video = Video::create(['id' => $id, 'user_id' => $account, 'legacy_owner' => $owner, 'kind' => $job['kind'],
                        'status' => $job['status'], 'root_id' => $root, 'payload' => $job,
                        'revisions_used' => $usage['revs'][$id] ?? 0,
                        'charge' => $charge,
                        'created_at' => Carbon::createFromTimestampMs($job['created']),
                        'updated_at' => Carbon::createFromTimestampMs($job['finished'] ?? $job['created'])]);
                    if ($archived) {
                        $video->delete();
                    } elseif ($job['status'] === 'antri') {
                        $queued[] = $video;
                    }
                    $assets = array_column($job['options']['images'] ?? [], 'url');
                    $assets[] = $job['options']['logo'] ?? '';
                    foreach (array_filter($assets) as $asset) {
                        $this->registerAsset($asset, $account, $owner);
                    }
                }
                // Sumber berurutan dari yang terbaru. Worker lama mengambil
                // yang paling lama terlebih dahulu saat memulihkan antrean.
                foreach (array_reverse($queued) as $video) {
                    RenderVideo::enqueue($video);
                }
                // Induk revisi mungkin sudah keluar dari daftar 100 video lama.
                foreach (Video::whereColumn('id','!=','root_id')->get() as $child) {
                    if (!Video::withTrashed()->whereKey($child->root_id)->exists()) {
                        $root = Video::create(['id' => $this->id($child->root_id), 'user_id' => $child->user_id,
                            'legacy_owner' => $child->legacy_owner, 'root_id' => $child->root_id, 'kind' => 'auto', 'status' => 'arsip',
                            'revisions_used' => $usage['revs'][$child->root_id] ?? 0, 'payload' => []]);
                        $root->delete();
                    }
                }
                foreach (array_unique($devices) as $device) {
                    $used = $usage['devices'][$device] ?? 0;
                    foreach ($ipByDevice[$device] ?? [] as $ip) {
                        $used = max($used, $usage['ips'][$ip] ?? 0);
                    }
                    DB::table('legacy_devices')->insert(['owner' => $this->owner($device), 'used' => $used, 'bonus' => $usage['bonus'][$device] ?? 0]);
                }
                foreach ($projects as $id => $p) {
                    DB::table('projects')->insert(['id' => $id, 'user_id' => $admin->id, 'payload' => json_encode($p, JSON_THROW_ON_ERROR),
                        'created_at' => now(), 'updated_at' => Carbon::createFromTimestampMs($p['_updated'] ?? now()->getTimestampMs())]);
                }
                foreach (['uploads','uploads/u','tts'] as $dir) {
                    foreach (glob($this->source.'/'.$dir.'/*') as $asset) {
                        if (is_file($asset) && !is_link($asset) && !DB::table('media_assets')->where('path','/media/'.$dir.'/'.basename($asset))->exists()) {
                            $this->registerAsset('/media/'.$dir.'/'.basename($asset), $admin->id, null);
                        }
                    }
                }
            });
            $this->info('Impor selesai.');
            return self::SUCCESS;
        });
    }

    private function registerAsset(string $url, ?int $account, ?string $owner): void
    {
        if (preg_match('~^/media/(?:uploads/(?:u/)?[\w-]+\.(?:png|jpeg|jpg|webp|gif)|tts/[\w-]+\.mp3)$~iD', $url)) {
            DB::table('media_assets')->updateOrInsert(['path' => $url, 'user_id' => $account, 'legacy_owner' => $owner]);
        }
    }

    private function copyMedia(): void
    {
        $dest = config('studio.data');
        File::ensureDirectoryExists($dest);
        if (realpath($dest) === $this->source || str_starts_with(realpath($dest).'/', $this->source.'/')) {
            throw new RuntimeException('Pilih direktori media Laravel terpisah dari snapshot.');
        }
        foreach (self::MEDIA_DIRS as $dir) {
            if (!is_dir($this->source.'/'.$dir)) {
                continue;
            }
            $files = (new Finder)->files()->in($this->source.'/'.$dir)->exclude(['node_modules', 'tmp']);
            foreach ($files as $file) {
                if ($file->isLink()) {
                    continue;
                }
                $target = $dest.'/'.$dir.'/'.$file->getRelativePathname();
                File::ensureDirectoryExists(dirname($target));
                if (is_file($target)) {
                    if (hash_file('sha256', $target) !== hash_file('sha256', $file->getRealPath())) {
                        throw new RuntimeException('Berkas target berbeda: '.$target);
                    }
                    continue;
                }
                $tmp = tempnam(dirname($target), '.import-');
                try {
                    $source = $file->getRealPath();
                    if (!copy($source, $tmp) || hash_file('sha256', $source) !== hash_file('sha256', $tmp)) {
                        throw new RuntimeException('Salinan media tidak cocok: '.$file->getRelativePathname());
                    }
                    if (!chmod($tmp, 0660) || !rename($tmp, $target)) {
                        throw new RuntimeException('Gagal menyimpan media: '.$file->getRelativePathname());
                    }
                } finally {
                    if (is_file($tmp)) {
                        unlink($tmp);
                    }
                }
            }
        }
    }
}
