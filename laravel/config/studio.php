<?php

$data = env('STUDIO_DATA', storage_path('app/private/studio'));

return [
    'root' => dirname(base_path()),
    'data' => $data,
    'avatar_probe_socket' => env('AVATAR_PROBE_SOCKET'),
    'node' => env('STUDIO_NODE', 'node'),
    'legacy_download' => env('STUDIO_LEGACY_DOWNLOAD', $data.'/legacy/terowongan-tbm.mp4'),
];
