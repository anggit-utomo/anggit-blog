<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Migration\Migration;

return new class extends Migration {
    public function up(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
ALTER TABLE "posts"
    ADD COLUMN "draft_title" TEXT NULL,
    ADD COLUMN "draft_slug" VARCHAR(255) NULL,
    ADD COLUMN "draft_summary" TEXT NULL,
    ADD COLUMN "draft_content" TEXT NULL,
    ADD COLUMN "draft_categories_json" TEXT NULL,
    ADD COLUMN "draft_category" VARCHAR(100) NULL,
    ADD COLUMN "draft_status" VARCHAR(20) NULL,
    ADD COLUMN "draft_updated_at" TIMESTAMP NULL;
SQL);
    }

    public function down(ConnectionInterface $connection): void
    {
        $this->execute($connection, <<<'SQL'
ALTER TABLE "posts"
    DROP COLUMN "draft_updated_at",
    DROP COLUMN "draft_status",
    DROP COLUMN "draft_category",
    DROP COLUMN "draft_categories_json",
    DROP COLUMN "draft_content",
    DROP COLUMN "draft_summary",
    DROP COLUMN "draft_slug",
    DROP COLUMN "draft_title";
SQL);
    }
};
