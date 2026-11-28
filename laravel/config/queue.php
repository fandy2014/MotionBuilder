<?php

return ['default' => env('QUEUE_CONNECTION', 'database'), 'connections' => ['database' => [
    'driver' => 'database', 'connection' => null, 'table' => 'jobs', 'queue' => 'default',
    'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 14520), 'after_commit' => false,
]]];
