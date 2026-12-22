<?php

declare(strict_types=1);

namespace App\Blog\Service;

interface PostServiceInterface
{
    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    public function latestPublished(int $limit = 5): array;

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, summary: string, readTimeMinutes: int, publishedAt: string}>
     */
    public function allPublished(): array;

    /**
     * @return array{id: int|null, title: string, slug: string, category: string, summary: string, readTimeMinutes: int, publishedAt: string, contentHtml: string}|null
     */
    public function publishedBySlug(string $slug): ?array;
}
