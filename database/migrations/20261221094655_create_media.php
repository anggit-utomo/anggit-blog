<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'CREATE TABLE "media" (
    "id" SERIAL PRIMARY KEY,
    "filename" VARCHAR(255) NOT NULL DEFAULT \'\',
    "original_filename" VARCHAR(255) NOT NULL DEFAULT \'\',
    "mime_type" VARCHAR(100) NOT NULL DEFAULT \'\',
    "size" INTEGER NOT NULL DEFAULT 0,
    "disk" VARCHAR(50) NOT NULL DEFAULT \'\',
    "path" VARCHAR(1000) NOT NULL DEFAULT \'\',
    "metadata" TEXT,
    "created_at" VARCHAR(255),
    "updated_at" VARCHAR(255)
);');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'DROP TABLE "media";');
    }
};
