<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Post;
use App\Blog\Repository\PostRepository;
use DateTimeImmutable;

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
                'updatedAt' => $post->updatedAt?->format('Y-m-d H:i')
                    ?? $post->publishedAt?->format('Y-m-d H:i')
                    ?? '—',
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
     * @return array{id: int|null, title: string, slug: string, summary: string, content: string, category: string, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED'}
     */
    public function postForEditor(int $id): ?array
    {
        $post = $this->posts->find($id);

        if (!$post instanceof Post || $post->deletedAt !== null) {
            return null;
        }

        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'summary' => $post->summary,
            'content' => $post->content,
            'category' => $post->category,
            'status' => $this->statusOf($post),
        ];
    }

    /**
     * @param array{title: string, slug: string, summary: string, content: string, category: string, status: string} $input
     * @return array{post: array{id: int|null, title: string, slug: string, summary: string, content: string, category: string, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED'}|null, errors: array<string, string>}
     */
    public function savePost(?int $id, array $input): array
    {
        $errors = [];
        $title = trim($input['title']);
        $slug = trim(strtolower($input['slug']));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        $summary = trim($input['summary']);
        $content = trim($input['content']);
        $category = trim($input['category']);
        $status = strtoupper($input['status']);

        if ($title === '') {
            $errors['title'] = 'Enter a title.';
        }
        if ($content === '') {
            $errors['content'] = 'Add some Markdown content.';
        }
        if ($slug === '') {
            $errors['slug'] = 'Enter a valid slug.';
        }
        if ($this->posts->existsBy(['slug' => $slug])) {
            $existing = $this->posts->findOneBy(['slug' => $slug]);
            if (!$existing instanceof Post || $existing->id !== $id) {
                $errors['slug'] = 'That slug is already in use.';
            }
        }
        if (!in_array($status, ['DRAFT', 'PUBLISHED'], true)) {
            $errors['status'] = 'Choose Draft or Published.';
        }

        $post = $id === null ? new Post() : $this->posts->find($id);
        if (!$post instanceof Post || $post->deletedAt !== null) {
            return ['post' => null, 'errors' => ['post' => 'This post could not be found.']];
        }

        if ($post->publishedAt !== null && $post->slug !== $slug) {
            $errors['slug'] = 'A published post’s slug cannot be changed.';
        }

        if ($errors !== []) {
            return ['post' => null, 'errors' => $errors];
        }

        $post->title = $title;
        $post->slug = $post->publishedAt !== null ? $post->slug : $slug;
        $post->summary = $summary;
        $post->content = $content;
        $post->category = $category;
        $post->readTimeMinutes = max(1, (int) ceil(str_word_count(strip_tags($content)) / 200));
        $post->updatedAt = new DateTimeImmutable();
        $post->publishedAt = $status === 'PUBLISHED' ? ($post->publishedAt ?? new DateTimeImmutable()) : null;
        $this->posts->save($post);

        return [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'summary' => $post->summary,
                'content' => $post->content,
                'category' => $post->category,
                'status' => $this->statusOf($post),
            ],
            'errors' => [],
        ];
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
