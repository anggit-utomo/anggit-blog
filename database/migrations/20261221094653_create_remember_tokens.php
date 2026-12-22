<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "remember_tokens" (
    "id" SERIAL PRIMARY KEY,
    "guard" VARCHAR(100) NOT NULL,
    "user_id" VARCHAR(100) NOT NULL,
    "selector" VARCHAR(64) NOT NULL UNIQUE,
    "validator_hash" VARCHAR(64) NOT NULL,
    "expires_at" TIMESTAMP NOT NULL,
    "user_agent" VARCHAR(255),
    "created_at" TIMESTAMP
);');

        $this->execute($connection, 'CREATE INDEX "remember_tokens_expires_at_index" ON "remember_tokens" ("expires_at");');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "remember_tokens";');
    }
};
