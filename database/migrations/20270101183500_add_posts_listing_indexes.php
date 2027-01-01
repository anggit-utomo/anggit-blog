<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute(
            $connection,
            'CREATE INDEX "posts_published_at_idx" ON "posts" ("published_at" DESC) WHERE "deleted_at" IS NULL AND "published_at" IS NOT NULL;',
        );
        $this->execute(
            $connection,
            'CREATE INDEX "posts_category_published_at_idx" ON "posts" ("category", "published_at" DESC) WHERE "deleted_at" IS NULL AND "published_at" IS NOT NULL;',
        );
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, 'DROP INDEX IF EXISTS "posts_category_published_at_idx";');
        $this->execute($connection, 'DROP INDEX IF EXISTS "posts_published_at_idx";');
    }
};
