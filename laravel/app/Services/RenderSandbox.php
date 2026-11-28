<?php
namespace App\Services;

use Symfony\Component\Process\Process;

final class RenderSandbox
{
    public static function process(array $mounts, array $command, ?string $stdin = null, int $timeout = 600): Process
    {
        $args = ['/usr/bin/env','-i','/usr/bin/bwrap','--unshare-all','--unshare-user','--die-with-parent','--new-session','--cap-drop','ALL','--dev','/dev','--tmpfs','/tmp','--dir','/tmp/home','--dir','/app','--symlink','usr/bin','/bin','--symlink','usr/lib','/lib','--symlink','usr/lib64','/lib64','--setenv','PATH','/usr/bin','--setenv','HOME','/tmp/home','--setenv','VG_DATA','/work','--setenv','LANG','C.UTF-8'];
        foreach (['/usr/bin','/usr/lib','/usr/lib64','/usr/share/fonts','/etc/fonts','/usr/share/fontconfig','/usr/share/nodejs','/etc/ld.so.cache'] as $path) {
            if (file_exists($path)) array_push($args,'--ro-bind',$path,$path);
        }
        array_push($args,'--ro-bind',config('studio.root').'/scripts/render-guard.py','/app/render-guard.py');
        foreach ($mounts as [$mode,$src,$dest]) array_push($args,$mode,$src,$dest);
        return new Process([...$args,'--chdir','/app','--','/usr/bin/python3','-I','/app/render-guard.py',...$command], '/', null, $stdin, $timeout);
    }
}
