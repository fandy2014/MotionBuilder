<?php

namespace App\Services;

use Closure;
use RuntimeException;
use Symfony\Component\Process\Process;

class Engine
{
    public function run(string $action, array $arguments = [], ?Closure $progress = null): array
    {
        if (!in_array($action, ['catalog','speech','edit'], true)) throw new RuntimeException('Unsupported engine action');
        $root = config('studio.root');
        $env = ['VG_DATA' => config('studio.data')];
        foreach (array_keys(array_merge(getenv(), $_ENV, $_SERVER)) as $key) {
            if (preg_match('/^(APP_KEY|APP_PREVIOUS_KEYS|DB_|REDIS_|MAIL_|AWS_|SESSION_|HTTP_|PHP_AUTH_|REQUEST_)/', $key)) {
                $env[$key] = false;
            }
        }
        $p = new Process([config('studio.node'), $root.'/server/studio-worker.mjs', $action], $root,
            $env, json_encode($arguments, JSON_THROW_ON_ERROR), $action === 'render' ? 14300 : 420);
        $buffer = '';
        $result = null;
        $p->run(function ($type, $chunk) use (&$buffer, &$result, $progress, $p) {
            if ($type !== Process::OUT) {
                return;
            }
            $buffer .= $chunk;
            while (($end = strpos($buffer, "\n")) !== false) {
                $line = json_decode(substr($buffer, 0, $end), true);
                $buffer = substr($buffer, $end + 1);
                if (($line['type'] ?? '') === 'progress' && $progress) {
                    $progress($line['data']);
                }
                if (($line['type'] ?? '') === 'result') {
                    $result = $line['data'];
                }
            }
            $p->clearOutput();
        });
        if (!$p->isSuccessful() || $result === null) {
            throw new RuntimeException(mb_substr(trim($p->getErrorOutput()) ?: 'Mesin video gagal memberikan hasil.', -1000));
        }
        return $result;
    }
}
