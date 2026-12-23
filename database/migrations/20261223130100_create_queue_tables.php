<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
CREATE TABLE "jobs" (
    "id" VARCHAR(36) PRIMARY KEY,
    "queue" VARCHAR(255) NOT NULL DEFAULT 'default',
    "payload" TEXT NOT NULL,
    "attempts" INTEGER NOT NULL DEFAULT 0,
    "reserved_at" TIMESTAMP NULL,
    "available_at" TIMESTAMP NOT NULL,
    "created_at" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL);
        $this->execute($connection, 'CREATE INDEX "jobs_queue_available_at_index" ON "jobs" ("queue", "available_at");');
        $this->execute($connection, <<<'SQL'
CREATE TABLE "failed_jobs" (
    "id" VARCHAR(36) PRIMARY KEY,
    "queue" VARCHAR(255) NOT NULL,
    "payload" TEXT NOT NULL,
    "exception" TEXT NOT NULL,
    "failed_at" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL);
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, 'DROP TABLE "failed_jobs";');
        $this->execute($connection, 'DROP TABLE "jobs";');
    }
};
