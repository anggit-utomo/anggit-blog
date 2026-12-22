<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "permissions" (
    "id" SERIAL PRIMARY KEY,
    "key" VARCHAR(255) NOT NULL UNIQUE,
    "label" VARCHAR(255) NOT NULL,
    "group" VARCHAR(255) NOT NULL,
    "created_at" VARCHAR(255)
);');

        $this->execute($connection, 'CREATE INDEX "permissions_group_index" ON "permissions" ("group");');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "permissions";');
    }
};
