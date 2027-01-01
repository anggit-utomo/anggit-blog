<?php

declare(strict_types=1);

use Marko\Database\Connection\ConnectionInterface;
use Marko\Database\Connection\StatementInterface;
use Marko\Database\Migration\Migration;

it('creates and drops partial listing indexes on posts', function (): void {
    $migrationPath = dirname(__DIR__) . '/database/migrations/20270101183500_add_posts_listing_indexes.php';

    expect(is_file($migrationPath))->toBeTrue();

    /** @var Migration $migration */
    $migration = require $migrationPath;

    $connection = new class implements ConnectionInterface {
        /** @var list<string> */
        public array $executedSql = [];

        public function connect(): void {}
        public function disconnect(): void {}
        public function isConnected(): bool { return true; }
        public function query(string $sql, array $bindings = []): array { return []; }

        public function execute(string $sql, array $bindings = []): int
        {
            $this->executedSql[] = $sql;
            return 0;
        }

        public function prepare(string $sql): StatementInterface
        {
            throw new RuntimeException('Not implemented in test spy.');
        }

        public function lastInsertId(): int { return 0; }
        public function driverName(): string { return 'pgsql'; }
        public function supportsReturning(): bool { return true; }

        public function quoteIdentifier(string $identifier): string
        {
            return '"' . str_replace('"', '""', $identifier) . '"';
        }
    };

    $migration->up($connection);

    expect($connection->executedSql)->toBe([
        'CREATE INDEX "posts_published_at_idx" ON "posts" ("published_at" DESC) WHERE "deleted_at" IS NULL AND "published_at" IS NOT NULL;',
        'CREATE INDEX "posts_category_published_at_idx" ON "posts" ("category", "published_at" DESC) WHERE "deleted_at" IS NULL AND "published_at" IS NOT NULL;',
    ]);

    $connection->executedSql = [];
    $migration->down($connection);

    expect($connection->executedSql)->toBe([
        'DROP INDEX IF EXISTS "posts_category_published_at_idx";',
        'DROP INDEX IF EXISTS "posts_published_at_idx";',
    ]);
});
