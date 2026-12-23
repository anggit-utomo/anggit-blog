<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'ALTER TABLE "posts" ALTER COLUMN "updated_at" DROP NOT NULL;');
    }

    public function down(
        ConnectionInterface $connection,
    ): void {
        $this->execute($connection, 'ALTER TABLE "posts" ALTER COLUMN "updated_at" SET NOT NULL;');
    }
};
