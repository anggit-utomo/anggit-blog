<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
CREATE TABLE "categories" (
    "id" SERIAL PRIMARY KEY,
    "name" VARCHAR(100) NOT NULL UNIQUE,
    "slug" VARCHAR(120) NOT NULL UNIQUE,
    "status" VARCHAR(20) NOT NULL DEFAULT 'ACTIVE'
);
SQL);
        $this->execute($connection, <<<'SQL'
ALTER TABLE "posts"
    ADD COLUMN "categories_json" TEXT NOT NULL DEFAULT '[]';
SQL);
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, 'ALTER TABLE "posts" DROP COLUMN "categories_json";');
        $this->execute($connection, 'DROP TABLE "categories";');
    }
};
