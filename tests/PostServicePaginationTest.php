<?php

declare(strict_types=1);

use App\Blog\Repository\PostRepository;
use App\Blog\Service\PostService;
use DateTimeImmutable;
use Marko\Database\Entity\Entity;
use Marko\Database\Entity\EntityCollection;
use Marko\Database\Repository\RepositoryQueryBuilder;
use SortDirection;

/**
 * @param list<array<string, mixed>> $rows
 * @return array{0: PostRepository, 1: object}
 */
function fakeRecordingPostRepository(array $rows, int $total): array
{
    $log = (object) ['queries' => []];

    $repository = new class($rows, $total, $log) extends PostRepository {
        /** @param list<array<string, mixed>> $rows */
        public function __construct(
            private array $rows,
            private int $total,
            private object $log,
        ) {}

        public function find(int|string $id): ?Entity
        {
            return null;
        }

        public function query(): RepositoryQueryBuilder
        {
            $record = [
                'select' => [],
                'where' => [],
                'whereNull' => [],
                'whereNotNull' => [],
                'orderBy' => [],
                'limit' => null,
                'offset' => null,
                'terminal' => null,
            ];
            $this->log->queries[] = &$record;

            return new class($this->rows, $this->total, $record) extends RepositoryQueryBuilder {
                /**
                 * @param list<array<string, mixed>> $rows
                 * @param array<string, mixed> $record
                 */
                public function __construct(
                    private array $rows,
                    private int $total,
                    private array &$record,
                ) {}

                public function select(string ...$columns): static
                {
                    $this->record['select'] = array_values($columns);
                    return $this;
                }

                public function where(string $column, mixed $operator = null, mixed $value = null): static
                {
                    $this->record['where'][] = [$column, $operator, $value];
                    return $this;
                }

                public function whereNull(string $column): static
                {
                    $this->record['whereNull'][] = $column;
                    return $this;
                }

                public function whereNotNull(string $column): static
                {
                    $this->record['whereNotNull'][] = $column;
                    return $this;
                }

                public function orderBy(string $column, SortDirection|string $direction = SortDirection::Ascending): static
                {
                    $this->record['orderBy'][] = [$column, $direction];
                    return $this;
                }

                public function limit(int $limit): static
                {
                    $this->record['limit'] = $limit;
                    return $this;
                }

                public function offset(int $offset): static
                {
                    $this->record['offset'] = $offset;
                    return $this;
                }

                public function get(): array
                {
                    $this->record['terminal'] = 'get';
                    return $this->rows;
                }

                public function count(?string $column = null): int
                {
                    $this->record['terminal'] = 'count';
                    return $this->total;
                }

                public function getEntities(): EntityCollection
                {
                    throw new RuntimeException('Listing queries must not hydrate full Post entities.');
                }
            };
        }
    };

    return [$repository, $log];
}

it('paginates published posts and selects only listing columns without content', function (): void {
    $rows = [
        [
            'id' => 15,
            'title' => 'Second page post',
            'slug' => 'second-page-post',
            'category' => 'PHP',
            'categories_json' => '["PHP","Marko"]',
            'summary' => 'Short summary.',
            'read_time_minutes' => 4,
            'published_at' => '2026-12-20 10:00:00',
        ],
    ];

    [$repository, $log] = fakeRecordingPostRepository($rows, 25);
    $service = new PostService($repository);

    $result = $service->paginatedPublished(page: 2, perPage: 12);

    expect($result['meta'])->toBe([
        'page' => 2,
        'perPage' => 12,
        'total' => 25,
        'totalPages' => 3,
        'hasPrevious' => true,
        'hasNext' => true,
    ]);

    expect($result['items'])->toBe([
        [
            'id' => 15,
            'title' => 'Second page post',
            'slug' => 'second-page-post',
            'category' => 'PHP',
            'categories' => ['PHP', 'Marko'],
            'summary' => 'Short summary.',
            'readTimeMinutes' => 4,
            'publishedAt' => '2026-12-20',
        ],
    ]);

    expect($log->queries)->toHaveCount(2);

    $countQuery = $log->queries[0];
    expect($countQuery['terminal'])->toBe('count')
        ->and($countQuery['whereNotNull'])->toBe(['published_at'])
        ->and($countQuery['whereNull'])->toBe(['deleted_at']);

    $selectQuery = $log->queries[1];
    expect($selectQuery['terminal'])->toBe('get')
        ->and($selectQuery['select'])->toBe([
            'id',
            'title',
            'slug',
            'category',
            'categories_json',
            'summary',
            'read_time_minutes',
            'published_at',
        ])
        ->and($selectQuery['select'])->not->toContain('content')
        ->and($selectQuery['limit'])->toBe(12)
        ->and($selectQuery['offset'])->toBe(12);
});

it('clamps invalid page and perPage arguments safely', function (): void {
    [$repository, $log] = fakeRecordingPostRepository([], 0);
    $service = new PostService($repository);

    $result = $service->paginatedPublished(page: -5, perPage: 500);

    expect($result['meta'])->toBe([
        'page' => 1,
        'perPage' => 50,
        'total' => 0,
        'totalPages' => 1,
        'hasPrevious' => false,
        'hasNext' => false,
    ]);

    expect($log->queries[1]['limit'])->toBe(50)
        ->and($log->queries[1]['offset'])->toBe(0);
});

it('caps allPublished and avoids hydrating full post entities', function (): void {
    [$repository, $log] = fakeRecordingPostRepository([], 0);
    $service = new PostService($repository);

    $items = $service->allPublished();

    expect($items)->toBe([])
        ->and($log->queries[1]['limit'])->toBe(20)
        ->and($log->queries[1]['offset'])->toBe(0)
        ->and($log->queries[1]['select'])->not->toContain('content');
});

it('selects only listing columns for latestPublished', function (): void {
    $rows = [
        [
            'id' => 1,
            'title' => 'Latest post',
            'slug' => 'latest-post',
            'category' => 'Docker',
            'categories_json' => '[]',
            'summary' => 'Docker summary.',
            'read_time_minutes' => 2,
            'published_at' => (new DateTimeImmutable('2026-12-21 08:30:00'))->format('Y-m-d H:i:s'),
        ],
    ];

    [$repository, $log] = fakeRecordingPostRepository($rows, 1);
    $service = new PostService($repository);

    $items = $service->latestPublished(5);

    expect($items)->toHaveCount(1)
        ->and($items[0]['categories'])->toBe(['Docker'])
        ->and($items[0]['publishedAt'])->toBe('2026-12-21')
        ->and($log->queries)->toHaveCount(1)
        ->and($log->queries[0]['terminal'])->toBe('get')
        ->and($log->queries[0]['select'])->not->toContain('content')
        ->and($log->queries[0]['limit'])->toBe(5);
});
