<?php

declare(strict_types=1);

return [
    'queue' => 'default',
    'retry_after' => 90,
    'queues' => [
        'audio' => ['retry_after' => 360],
    ],
    'timeout' => 300,
    'max_attempts' => 3,
    'backoff' => [30, 120],
    'restart_signal_driver' => 'file',
    'restart_signal' => 'storage/queue/restart',
];
