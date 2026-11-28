<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class AnimalAvatar
{
    public const MAX_SECONDS = 60;
    public const MAX_KIB = 25600;

    public static function directory(string $id): string
    {
        return config('studio.data').'/avatars/'.$id;
    }

    public static function duration(string $path): float
    {
        if ($socket = config('studio.avatar_probe_socket')) {
            // The shared FPM service cannot create namespaces. Send only bytes,
            // never a filename or command, to the dedicated sandbox launcher.
            $stream = @stream_socket_client('unix://'.$socket, $errno, $error, 2);
            $raw = '';
            if ($stream) {
                stream_set_timeout($stream, 15);
                $input = fopen($path, 'rb');
                try {
                    if ($input && stream_copy_to_stream($input, $stream) === filesize($path)
                        && stream_socket_shutdown($stream, STREAM_SHUT_WR)) {
                        $raw = stream_get_contents($stream, 8192);
                    }
                } finally {
                    if ($input) fclose($input);
                    fclose($stream);
                }
            }
        } else {
            $probe = RenderSandbox::process([['--ro-bind',$path,'/input']], ['ffprobe', '-v', 'error', '-protocol_whitelist', 'file',
            '-format_whitelist', 'mov', '-max_streams', '8', '-select_streams', 'V:0', '-show_entries',
            'stream=width,height,duration:format=duration', '-of', 'json', '/input']);
            $probe->setTimeout(10);
            $raw = $probe->run() === 0 ? $probe->getOutput() : '';
        }
        if ($raw) {
            $meta = json_decode($raw, true);
            $video = $meta['streams'][0] ?? [];
            $seconds = (float) ($meta['format']['duration'] ?? 0);
            if (($video['width'] ?? 0) > 0 && ($video['height'] ?? 0) > 0 && $seconds > 0
                && max($seconds, (float) ($video['duration'] ?? 0)) <= self::MAX_SECONDS) {
                return $seconds;
            }
        }
        throw ValidationException::withMessages(['video' => 'Unggah video yang dapat dibaca, maksimal '.self::MAX_SECONDS.' detik.']);
    }

}
