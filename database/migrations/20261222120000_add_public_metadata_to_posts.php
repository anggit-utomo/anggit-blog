<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
ALTER TABLE "posts"
    ADD COLUMN "category" VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN "summary" TEXT NOT NULL DEFAULT '',
    ADD COLUMN "read_time_minutes" INTEGER NOT NULL DEFAULT 1;
SQL);
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
ALTER TABLE "posts"
    DROP COLUMN "read_time_minutes",
    DROP COLUMN "summary",
    DROP COLUMN "category";
SQL);
    }
};
