<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Post;
use App\Blog\Repository\PostRepository;
use DateTimeImmutable;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use SortDirection;

class PostService implements PostServiceInterface
{
    public function __construct(private readonly PostRepository $posts) {}

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    public function latestPublished(int $limit = 5): array
    {
        return $this->serializeList(
            $this->posts->query()
                ->whereNotNull('published_at')
                ->where('published_at', '<=', new DateTimeImmutable())
                ->whereNull('deleted_at')
                ->orderBy('published_at', SortDirection::Descending)
                ->limit($limit)
                ->getEntities(),
        );
    }

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    public function allPublished(): array
    {
        return $this->serializeList(
            $this->posts->query()
                ->whereNotNull('published_at')
                ->where('published_at', '<=', new DateTimeImmutable())
                ->whereNull('deleted_at')
                ->orderBy('published_at', SortDirection::Descending)
                ->getEntities(),
        );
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

    /**
     * @param iterable<Post> $posts
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    private function serializeList(iterable $posts): array
    {
        $items = [];

        foreach ($posts as $post) {
            if (
                $post instanceof Post
                && $post->publishedAt !== null
                && $post->publishedAt <= new DateTimeImmutable()
                && $post->deletedAt === null
            ) {
                $items[] = $this->serialize($post);
            }
        }

        return $items;
    }

    /**
     * @return array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string}
     */
    private function serialize(Post $post): array
    {
        $categories = json_decode($post->categoriesJson, true);
        $categories = is_array($categories)
            ? array_values(array_filter($categories, 'is_string'))
            : [];
        if ($categories === [] && $post->category !== '') {
            $categories = [$post->category];
        }

        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'category' => $post->category,
            'categories' => $categories,
            'summary' => $post->summary,
            'readTimeMinutes' => $post->readTimeMinutes,
            'publishedAt' => $post->publishedAt?->format('Y-m-d') ?? '',
        ];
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
