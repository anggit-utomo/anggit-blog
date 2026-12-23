<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
CREATE TABLE "subscribers" (
    "id" SERIAL PRIMARY KEY,
    "email" VARCHAR(254) NOT NULL UNIQUE,
    "token" VARCHAR(64) NULL,
    "status" VARCHAR(20) NOT NULL DEFAULT 'PENDING',
    "created_at" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "confirmed_at" TIMESTAMP NULL,
    "updated_at" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL);
        $this->execute($connection, <<<'SQL'
CREATE TABLE "page_views" (
    "post_id" INTEGER NOT NULL REFERENCES "posts" ("id") ON DELETE CASCADE,
    "view_date" DATE NOT NULL,
    "views" INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY ("post_id", "view_date")
);
SQL);
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, 'DROP TABLE "page_views";');
        $this->execute($connection, 'DROP TABLE "subscribers";');
    }
};
