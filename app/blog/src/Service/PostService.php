<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Post;
use App\Blog\Repository\PostRepository;
use DateTimeImmutable;
use DateTimeInterface;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use SortDirection;

class PostService implements PostServiceInterface
{
    private const int DEFAULT_PER_PAGE = 12;
    private const int MAX_PER_PAGE = 50;
    private const int MAX_LEGACY_LIST_LIMIT = 20;

    /** @var list<string> */
    private const array LISTING_COLUMNS = [
        'id',
        'title',
        'slug',
        'category',
        'categories_json',
        'summary',
        'read_time_minutes',
        'published_at',
    ];

    public function __construct(private readonly PostRepository $posts) {}

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    public function latestPublished(int $limit = 5): array
    {
        $limit = max(1, min($limit, self::MAX_PER_PAGE));
        $now = new DateTimeImmutable();

        $rows = $this->publishedQuery($now)
            ->select(...self::LISTING_COLUMNS)
            ->orderBy('published_at', SortDirection::Descending)
            ->orderBy('id', SortDirection::Descending)
            ->limit($limit)
            ->get();

        return $this->serializeRows($rows);
    }

    /**
     * @return array{
     *     items: list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}>,
     *     meta: array{page: int, perPage: int, total: int, totalPages: int, hasPrevious: bool, hasNext: bool}
     * }
     */
    public function paginatedPublished(int $page = 1, int $perPage = self::DEFAULT_PER_PAGE): array
    {
        $page = max(1, $page);
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $now = new DateTimeImmutable();

        $total = $this->publishedQuery($now)->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $rows = $this->publishedQuery($now)
            ->select(...self::LISTING_COLUMNS)
            ->orderBy('published_at', SortDirection::Descending)
            ->orderBy('id', SortDirection::Descending)
            ->limit($perPage)
            ->offset($offset)
            ->get();

        return [
            'items' => $this->serializeRows($rows),
            'meta' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => $totalPages,
                'hasPrevious' => $page > 1,
                'hasNext' => $page < $totalPages,
            ],
        ];
    }

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    public function allPublished(): array
    {
        return $this->paginatedPublished(1, self::MAX_LEGACY_LIST_LIMIT)['items'];
    }

    /**
     * @return array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string, contentHtml: string}|null
     */
    public function publishedBySlug(string $slug): ?array
    {
        $post = $this->posts->findOneBy(['slug' => $slug]);

        if (
            !$post instanceof Post
            || $post->publishedAt === null
            || $post->publishedAt > new DateTimeImmutable()
            || $post->deletedAt !== null
        ) {
            return null;
        }

        return [
            ...$this->serialize($post),
            'contentHtml' => $this->renderMarkdown($post->content),
        ];
    }

    private function publishedQuery(DateTimeImmutable $now): \Marko\Database\Repository\RepositoryQueryBuilder
    {
        return $this->posts->query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->whereNull('deleted_at');
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    private function serializeRows(array $rows): array
    {
        $items = [];

        foreach ($rows as $row) {
            $category = (string) ($row['category'] ?? '');
            $categoriesJson = (string) ($row['categories_json'] ?? '[]');
            $publishedAt = $this->formatPublishedAt($row['published_at'] ?? null);

            $items[] = [
                'id' => isset($row['id']) ? (int) $row['id'] : null,
                'title' => (string) ($row['title'] ?? ''),
                'slug' => (string) ($row['slug'] ?? ''),
                'category' => $category,
                'categories' => $this->decodeCategories($categoriesJson, $category),
                'summary' => (string) ($row['summary'] ?? ''),
                'readTimeMinutes' => (int) ($row['read_time_minutes'] ?? 1),
                'publishedAt' => $publishedAt,
            ];
        }

        return $items;
    }

    /**
     * @return array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}
     */
    private function serialize(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'category' => $post->category,
            'categories' => $this->decodeCategories($post->categoriesJson, $post->category),
            'summary' => $post->summary,
            'readTimeMinutes' => $post->readTimeMinutes,
            'publishedAt' => $post->publishedAt?->format('Y-m-d') ?? '',
        ];
    }

    /**
     * @return list<string>
     */
    private function decodeCategories(string $categoriesJson, string $fallbackCategory): array
    {
        $categories = json_decode($categoriesJson, true);
        $categories = is_array($categories)
            ? array_values(array_filter($categories, 'is_string'))
            : [];

        if ($categories === [] && $fallbackCategory !== '') {
            return [$fallbackCategory];
        }

        return $categories;
    }

    private function formatPublishedAt(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value) && $value !== '') {
            try {
                return (new DateTimeImmutable($value))->format('Y-m-d');
            } catch (\Throwable) {
                return substr($value, 0, 10);
            }
        }

        return '';
    }

    private function renderMarkdown(string $markdown): string
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());

        return (string) (new MarkdownConverter($environment))->convert($markdown);
    }
}
