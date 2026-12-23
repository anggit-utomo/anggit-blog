<?php

declare(strict_types=1);

namespace App\Blog\Service;

use Marko\Database\Connection\ConnectionInterface;

final readonly class PageViewService implements PageViewServiceInterface
{
    public function __construct(private ConnectionInterface $connection) {}

    public function record(int $postId): void
    {
        $this->connection->execute(
            'INSERT INTO "page_views" ("post_id", "view_date", "views") VALUES (?, CURRENT_DATE, 1)
             ON CONFLICT ("post_id", "view_date") DO UPDATE SET "views" = "page_views"."views" + 1',
            [$postId],
        );
    }

    /** @return array{range:string,total:int,previousTotal:int,topPosts:list<array{title:string,slug:string,views:int}>,daily:list<array{date:string,views:int}>} */
    public function summary(int $days = 30): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $total = $this->connection->query('SELECT COALESCE(SUM("views"), 0) AS "total" FROM "page_views" WHERE "view_date" >= CURRENT_DATE - ((? - 1) * INTERVAL \'1 day\')', [$days]);
        $previous = $this->connection->query('SELECT COALESCE(SUM("views"), 0) AS "total" FROM "page_views" WHERE "view_date" >= CURRENT_DATE - ((? - 1) * INTERVAL \'1 day\') AND "view_date" < CURRENT_DATE - ((? - 1) * INTERVAL \'1 day\')', [$days * 2, $days]);
        $top = $this->connection->query('SELECT p."title", p."slug", SUM(v."views") AS "views" FROM "page_views" v JOIN "posts" p ON p."id" = v."post_id" WHERE v."view_date" >= CURRENT_DATE - ((? - 1) * INTERVAL \'1 day\') GROUP BY p."id", p."title", p."slug" ORDER BY "views" DESC LIMIT 10', [$days]);
        $daily = $this->connection->query('SELECT "view_date", SUM("views") AS "views" FROM "page_views" WHERE "view_date" >= CURRENT_DATE - ((? - 1) * INTERVAL \'1 day\') GROUP BY "view_date" ORDER BY "view_date"', [$days]);

        return [
            'range' => (string) $days, 'total' => (int) ($total[0]['total'] ?? 0), 'previousTotal' => (int) ($previous[0]['total'] ?? 0),
            'topPosts' => array_map(static fn (array $row): array => ['title' => (string) $row['title'], 'slug' => (string) $row['slug'], 'views' => (int) $row['views']], $top),
            'daily' => array_map(static fn (array $row): array => ['date' => (string) $row['view_date'], 'views' => (int) $row['views']], $daily),
        ];
    }
}
