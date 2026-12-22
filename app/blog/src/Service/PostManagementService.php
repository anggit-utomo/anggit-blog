<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Post;
use App\Blog\Repository\PostRepository;

final readonly class PostManagementService
{
    public function __construct(private PostRepository $posts) {}

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string, updatedAt: string, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED'}>
     */
    public function allPosts(): array
    {
        $items = [];

        foreach ($this->posts->findAll() as $post) {
            if (!$post instanceof Post || $post->deletedAt !== null) {
                continue;
            }

            $items[] = [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'categories' => $post->category === '' ? [] : [$post->category],
                'summary' => $post->summary,
                'readTimeMinutes' => $post->readTimeMinutes,
                'publishedAt' => $post->publishedAt?->format('Y-m-d') ?? '',
                'updatedAt' => $post->updatedAt?->format('Y-m-d H:i') ?? '',
                'status' => $this->statusOf($post),
            ];
        }

        usort(
            $items,
            static fn (array $left, array $right): int => $right['updatedAt'] <=> $left['updatedAt'],
        );

        return $items;
    }

    /**
     * @return 'DRAFT'|'PUBLISHED'|'SCHEDULED'
     */
    private function statusOf(Post $post): string
    {
        if ($post->publishedAt === null) {
            return 'DRAFT';
        }

        return $post->publishedAt > new \DateTimeImmutable() ? 'SCHEDULED' : 'PUBLISHED';
    }
}
