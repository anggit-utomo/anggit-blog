<?php

declare(strict_types=1);

use Marko\Config\Env;

return [
    'host' => Env::string('PIPER_HOST', '127.0.0.1'),
    'port' => Env::int('PIPER_PORT', 10200),
    'voice' => Env::string('PIPER_VOICE', 'en_US-lessac-medium'),
    'timeout' => Env::int('PIPER_TIMEOUT', 180),
];
