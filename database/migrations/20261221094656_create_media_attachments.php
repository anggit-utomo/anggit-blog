<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "media_attachments" (
    "id" SERIAL PRIMARY KEY,
    "media_id" INTEGER NOT NULL DEFAULT 0,
    "attachable_type" VARCHAR(255) NOT NULL DEFAULT \'\',
    "attachable_id" VARCHAR(255) NOT NULL DEFAULT \'0\'
);');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "media_attachments";');
    }
};
