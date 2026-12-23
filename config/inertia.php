<?php

declare(strict_types=1);

use Marko\Config\Env;

return [
    'ssr' => [
        'enabled' => Env::bool('INERTIA_SSR_ENABLED', false),
        'url' => Env::string('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),
    ],
];
