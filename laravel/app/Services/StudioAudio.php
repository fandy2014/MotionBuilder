<?php

namespace App\Services;

use InvalidArgumentException;

final class StudioAudio
{
    public static function path(string $name): string
    {
        if (!preg_match('/^[\w-]+\.wav$/D', $name)) {
            throw new InvalidArgumentException('Nama berkas audio tidak valid.');
        }

        $imported = config('studio.data').'/sfx/'.$name;
        return is_file($imported) && !is_link($imported)
            ? $imported
            : config('studio.root').'/data/sfx/'.$name;
    }
}
