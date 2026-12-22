<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
ALTER TABLE "posts"
    ADD COLUMN "updated_at" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN "deleted_at" TIMESTAMP NULL;
SQL);
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
ALTER TABLE "posts"
    DROP COLUMN "deleted_at",
    DROP COLUMN "updated_at";
SQL);
    }
};
