<?php

use Marko\Config\Env;

return [
    "driver" => "pgsql",
    "host" => Env::string("DB_HOST", "localhost"),
    "port" => Env::int("DB_PORT", 5433),
    "database" => Env::string("DB_DATABASE", "anggit_dev"),
    "username" => Env::string("DB_USERNAME", "postgresql"),
    "password" => Env::string("DB_PASSWORD", ""),
];
