<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "admin_users" (
    "id" SERIAL PRIMARY KEY,
    "email" VARCHAR(255) NOT NULL UNIQUE,
    "password" VARCHAR(255) NOT NULL,
    "name" VARCHAR(255) NOT NULL,
    "remember_token" VARCHAR(255),
    "remember_token_expires_at" TIMESTAMP,
    "is_active" VARCHAR(255) NOT NULL DEFAULT \'1\',
    "created_at" VARCHAR(255),
    "updated_at" VARCHAR(255)
);');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "admin_users";');
    }
};
