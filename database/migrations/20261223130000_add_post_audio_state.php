<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute($connection, 'ALTER TABLE "posts" ADD COLUMN "audio_status" VARCHAR(20) NOT NULL DEFAULT \'NOT_GENERATED\';');
        $this->execute($connection, 'ALTER TABLE "posts" ADD COLUMN "audio_hash" VARCHAR(64) NULL;');
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, 'ALTER TABLE "posts" DROP COLUMN "audio_hash";');
        $this->execute($connection, 'ALTER TABLE "posts" DROP COLUMN "audio_status";');
    }
};
