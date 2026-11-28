<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Video;
use App\Services\Engine;
use App\Services\StudioAudio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class MediaController
{
    public static function accessible(User $user, string $url): bool
    {
        return DB::table('media_assets')->where('path', $url)
            ->when(!$user->is_admin, fn ($q) => $q->where('user_id', $user->id))->exists();
    }

    public function file(Request $request, string $path)
    {
        if (preg_match('~^out/([a-z0-9-]+?)(?:-cover\.png|\.mp4)$~iD', $path, $match)) {
            Video::visible($request->user())->where('status', 'selesai')->findOrFail($match[1]);
        } elseif (preg_match('~^jobs/([a-z0-9-]+)/n[0-9]+\.mp3$~iD', $path, $match)) {
            Video::visible($request->user())->findOrFail($match[1]);
        } elseif (preg_match('~^(uploads/(u/)?[\w-]+\.(png|jpg|jpeg|gif|webp)|tts/[\w-]+\.mp3)$~iD', $path)) {
            abort_unless(self::accessible($request->user(), '/media/'.$path), 404);
        } elseif (preg_match('~^sfx/([\w-]+\.wav)$~D', $path, $match)) {
            return $this->privateFile(StudioAudio::path($match[1]));
        } else {
            abort(404);
        }
        return $this->privateFile(config('studio.data').'/'.$path);
    }

    public function music(string $name)
    {
        abort_unless(preg_match('/^musik(?:-[a-z]+)?\.mp3$/D', $name), 404);
        return $this->privateFile(config('studio.root').'/ui/music/'.$name);
    }

    public function legacy()
    {
        return $this->privateFile(config('studio.legacy_download'));
    }

    private function privateFile(string $file)
    {
        abort_unless(is_file($file), 404);
        return response()->file($file, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'])->setPrivate();
    }

    private function catalog(Engine $engine): array
    {
        return Cache::remember('studio.catalog.v1', 3600, fn () => $engine->run('catalog'));
    }

    public function presets(Engine $engine)
    {
        $catalog = $this->catalog($engine);
        unset($catalog['sfx'], $catalog['models']);
        return $catalog + ['buyText' => DB::table('studio_settings')->value('buy_text')];
    }

    public function models(Request $r, Engine $engine)
    {
        return $this->catalog($engine)['models'][$r->query('provider') === 'codex' ? 'codex' : 'claude'];
    }

    public function sfx(Engine $engine)
    {
        return $this->catalog($engine)['sfx'] + ['music' => '/media/sfx/musik.wav', 'whoosh' => '/media/sfx/sfx-whoosh.wav'];
    }

    public function speech(Request $request, Engine $engine)
    {
        $preview = $request->isMethod('GET');
        $args = $request->validate(['text' => $preview ? 'prohibited' : 'required|string|max:2000',
            'voice' => 'nullable|string|max:64', 'rate' => 'nullable|max:12', 'pitch' => 'nullable|max:12']);
        $data = $engine->run('speech', $args + ['preview' => $preview, 'owner' => $preview ? 'preview' : $request->user()->id]);
        if ($preview) {
            return $this->privateFile(config('studio.data').'/'.substr($data['url'], 7));
        }
        DB::table('media_assets')->updateOrInsert(['user_id' => $request->user()->id, 'path' => $data['url']]);
        return $data;
    }

    public function upload(Request $request)
    {
        $normalize = $request->is('api/assets');
        $request->validate(['file' => ['required', 'file', 'mimetypes:image/png,image/jpeg,image/webp,image/gif',
            'dimensions:max_width=12000,max_height=12000', 'max:'.($normalize ? 10240 : 25600)]]);
        $file = $request->file('file');
        $ext = ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif'][$file->getMimeType()];
        $name = Str::uuid().'.'.($normalize ? 'png' : $ext);
        $folder = 'uploads'.($normalize ? '/u' : '');
        $dir = config('studio.data').'/'.$folder;
        File::ensureDirectoryExists($dir);
        $url = '/media/'.$folder.'/'.$name;
        try {
            if ($normalize) {
                $size = $request->query('kind') === 'logo' ? 600 : 1600;
                $p = new Process(['ffmpeg','-v','error','-nostdin','-protocol_whitelist','file,pipe','-i',$file->getRealPath(),
                    '-frames:v','1','-vf',"scale='min($size,iw)':'min($size,ih)':force_original_aspect_ratio=decrease",$dir.'/'.$name]);
                abort_unless($p->run() === 0, 422, 'Gambar gagal dibaca.');
            } else {
                $file->move($dir, $name);
            }
            DB::table('media_assets')->insert(['user_id' => $request->user()->id, 'path' => $url]);
        } catch (Throwable $e) {
            File::delete($dir.'/'.$name);
            throw $e;
        }
        return ['url' => $url];
    }
}
