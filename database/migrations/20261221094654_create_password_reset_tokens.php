<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "password_reset_tokens" (
    "id" SERIAL PRIMARY KEY,
    "provider" VARCHAR(100) NOT NULL,
    "user_id" VARCHAR(255) NOT NULL,
    "token_hash" VARCHAR(64) NOT NULL,
    "created_at" TIMESTAMP NOT NULL
);');

        $this->execute($connection, 'CREATE UNIQUE INDEX "password_reset_tokens_provider_user_id_unique" ON "password_reset_tokens" ("provider", "user_id");');

        $this->execute($connection, 'CREATE INDEX "password_reset_tokens_created_at_index" ON "password_reset_tokens" ("created_at");');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "password_reset_tokens";');
    }
};
