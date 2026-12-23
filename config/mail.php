<?php

declare(strict_types=1);

use Marko\Config\Env;

return [
    'from' => [
        'address' => Env::string('MAIL_FROM_ADDRESS', ''),
        'name' => Env::string('MAIL_FROM_NAME', 'Anggit Ari Utomo'),
    ],
    'smtp' => [
        'host' => Env::string('MAIL_HOST', 'localhost'),
        'port' => Env::int('MAIL_PORT', 587),
        'encryption' => Env::string('MAIL_ENCRYPTION', 'tls'),
        'username' => Env::nullableString('MAIL_USERNAME'),
        'password' => Env::nullableString('MAIL_PASSWORD'),
        'timeout' => 30,
        'auth_mode' => 'login',
    ],
];
