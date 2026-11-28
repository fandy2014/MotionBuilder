<?php
namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

final class IsolatedRender
{
    private static function regular(string $path): string
    {
        if (realpath($path) !== $path || !is_file($path) || stat($path)['nlink'] !== 1) throw new RuntimeException('Invalid render file');
        return $path;
    }

    public static function run(Video $video, array $job): array
    {
        $id = $video->id;
        $kind = $video->kind;
        if (!preg_match('/^[a-z0-9-]{1,64}$/iD',$id) || !in_array($kind,['manual','avatar','auto'],true) || !$video->user_id) throw new RuntimeException('Pipeline not enabled');
        $data = config('studio.data');
        $root = config('studio.root');
        File::ensureDirectoryExists($data, 0700);
        $work = $data.'/.render-'.bin2hex(random_bytes(16));
        if (!mkdir($work,0700)) throw new RuntimeException('No private scratch');
        try {
            $mounts = [['--bind',$work,'/work']];
            if ($kind === 'avatar') {
                if (!in_array($job['animal'],['cat','dog'],true)) throw new RuntimeException('Invalid animal');
                $mounts[] = ['--ro-bind',self::regular(AnimalAvatar::directory($id).'/input'),'/input'];
                $mounts[] = ['--ro-bind',$root.'/scripts/animal-avatar.py','/app/avatar.py'];
                foreach (glob('/usr/local/lib/python*/dist-packages/{PIL,pillow.libs}',GLOB_BRACE) as $lib) $mounts[] = ['--ro-bind',$lib,$lib];
                $cmd = ['python3','-I','/app/avatar.py','/input','/work/result.mp4',$job['animal']];
                $stdin = null;
                $result = $work.'/result.mp4';
            } else {
                $project = $job['project'];
                $urls = [];
                foreach ($project['scenes'] as $scene) {
                    if (trim($scene['narration'] ?? '') !== '') throw new RuntimeException('Network narration not enabled');
                    if ($url = $scene['image'] ?? '') {
                        if (!preg_match('~^/media/uploads/(?:u/)?[\w-]+\.(?:png|jpe?g|webp|gif)$~iD',$url) || !DB::table('media_assets')->where('user_id',$video->user_id)->where('path',$url)->exists()) throw new RuntimeException('Image not owned');
                        $urls[] = $url;
                    }
                    foreach (['sfx','hit'] as $key) if ($url = $scene[$key] ?? '') {
                        if (!preg_match('~^/media/sfx/[\w-]+\.wav$~D',$url)) throw new RuntimeException('Invalid sound');
                        $urls[] = $url;
                    }
                }
                if ($project['musicOn'] ?? false) $urls[] = '/media/sfx/musik.wav';
                if (($project['whooshOn'] ?? true) !== false) $urls[] = '/media/sfx/sfx-whoosh.wav';
                foreach (array_unique($urls) as $url) {
                    $rel = substr($url,7);
                    File::ensureDirectoryExists(dirname($work.'/'.$rel),0700);
                    $source = str_starts_with($rel, 'sfx/') ? StudioAudio::path(substr($rel, 4)) : $data.'/'.$rel;
                    if (!copy(self::regular($source),$work.'/'.$rel)) throw new RuntimeException('Input staging failed');
                }
                foreach (['server','src','package.json','tsconfig.json','node_modules'] as $item) $mounts[] = ['--ro-bind',$root.'/'.$item,'/app/'.$item];
                // Chrome resolves its resource directory through /proc/self/exe.
                // Supply only a static link to the bundled binary, not host procfs.
                $shells = glob($root.'/node_modules/.remotion/chrome-headless-shell/*/linux64/*/chrome-headless-shell');
                if (count($shells) !== 1) throw new RuntimeException('Expected one installed headless shell');
                $mounts[] = ['--symlink', '/app'.substr($shells[0],strlen($root)), '/proc/self/exe'];
                $mounts[] = ['--setenv','LD_LIBRARY_PATH','/app/node_modules/@remotion/compositor-linux-x64-gnu'];
                $cmd = ['node','/app/server/studio-worker.mjs','manual-isolated'];
                $stdin = json_encode(['job'=>['kind'=>'manual','id'=>$id,'project'=>$project,'offlineSpeech'=>$kind === 'auto','draft'=>(bool)($job['draft'] ?? false)]], JSON_THROW_ON_ERROR);
                $result = $work.'/out/'.$id.'.mp4';
            }
            $process = RenderSandbox::process($mounts,$cmd,$stdin,1800);
            $process->mustRun();
            self::regular($result);
            $probe = RenderSandbox::process([['--ro-bind',$result,'/input']],['ffprobe','-v','error','-protocol_whitelist','file','-format_whitelist','mov','-select_streams','v:0','-show_entries','stream=codec_name','-of','csv=p=0','/input'],null,10);
            if (trim($probe->mustRun()->getOutput()) !== 'h264') throw new RuntimeException('Invalid MP4');
            $out = $data.'/out';
            File::ensureDirectoryExists($out,0700);
            if (realpath($out) !== $out || !link($result,$out.'/'.$id.'.mp4')) throw new RuntimeException('Publication failed');
            if ($kind === 'avatar') File::deleteDirectory(AnimalAvatar::directory($id));
            return array_merge($job,['id'=>$id,'kind'=>$kind,'status'=>'selesai','progress'=>$kind === 'avatar' ? 100 : 1,'stage'=>'Selesai','finished'=>now()->getTimestampMs(),'url'=>$kind === 'avatar' ? route('avatar.download',$id,false) : '/media/out/'.$id.'.mp4']);
        } finally { File::deleteDirectory($work); }
    }
}
