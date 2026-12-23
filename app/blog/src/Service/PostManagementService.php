<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Post;
use App\Blog\Repository\CategoryRepository;
use App\Blog\Repository\PostRepository;
use DateTimeImmutable;

final readonly class PostManagementService
{
    public function __construct(
        private PostRepository $posts,
        private CategoryRepository $categories,
    ) {}

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string, updatedAt: string, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED'}>
     */
    public function allPosts(): array
    {
        return $this->listPosts(false);
    }

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string, updatedAt: string, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED'}>
     */
    public function trashedPosts(): array
    {
        return $this->listPosts(true);
    }

    public function trashPost(int $id): bool
    {
        $post = $this->posts->find($id);
        if (!$post instanceof Post || $post->deletedAt !== null) {
            return false;
        }

        $post->deletedAt = new DateTimeImmutable();
        $post->updatedAt = $post->deletedAt;
        $this->posts->save($post);

        return true;
    }

    public function restorePost(int $id): bool
    {
        $post = $this->posts->find($id);
        if (!$post instanceof Post || $post->deletedAt === null) {
            return false;
        }

        $post->deletedAt = null;
        $post->updatedAt = new DateTimeImmutable();
        $this->posts->save($post);

        return true;
    }

    /**
     * @return list<array{id: int|null, title: string, slug: string, category: string, categories: list<string>, summary: string, readTimeMinutes: int, publishedAt: string, updatedAt: string, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED'}>
     */
    private function listPosts(bool $trashed): array
    {
        $items = [];

        foreach ($this->posts->findAll() as $post) {
            if (!$post instanceof Post || ($post->deletedAt !== null) !== $trashed) {
                continue;
            }

            $items[] = [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'categories' => $this->categoryNames($post),
                'summary' => $post->summary,
                'readTimeMinutes' => $post->readTimeMinutes,
                'publishedAt' => $post->publishedAt?->format('Y-m-d H:i') ?? '',
                'updatedAt' => $post->draftUpdatedAt?->format('Y-m-d H:i')
                    ?? $post->updatedAt?->format('Y-m-d H:i')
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
     * @return array{id: int|null, title: string, slug: string, summary: string, content: string, category: string, categories: list<string>, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED', scheduleAt: string, isPublished: bool}
     */
    public function postForEditor(int $id): ?array
    {
        $post = $this->posts->find($id);

        if (!$post instanceof Post || $post->deletedAt !== null) {
            return null;
        }

        return [
            'id' => $post->id,
            'title' => $post->draftTitle ?? $post->title,
            'slug' => $post->draftSlug ?? $post->slug,
            'summary' => $post->draftSummary ?? $post->summary,
            'content' => $post->draftContent ?? $post->content,
            'category' => $post->draftCategory ?? $post->category,
            'categories' => $this->categoryNames($post, true),
            'status' => $post->draftStatus ?? $this->statusOf($post),
            'scheduleAt' => $this->statusOf($post) === 'SCHEDULED'
                ? $post->publishedAt?->format(DATE_ATOM) ?? ''
                : '',
            'isPublished' => $post->publishedAt !== null,
            'audioStatus' => $post->audioStatus,
        ];
    }

    /**
     * @param array{title: string, slug: string, summary: string, content: string, category: string, categories: list<string>, status: string, scheduleAt?: string} $input
     * @return array{postId: int|null, errors: array<string, string>}
     */
    public function autosavePost(?int $id, array $input): array
    {
        $values = $this->normalize($input);
        $post = $id === null ? new Post() : $this->posts->find($id);

        if (!$post instanceof Post || $post->deletedAt !== null) {
            return ['postId' => null, 'errors' => ['post' => 'This post could not be found.']];
        }

        $errors = $this->validate($values, $id, $post);
        if ($errors !== []) {
            return ['postId' => null, 'errors' => $errors];
        }

        if ($post->publishedAt === null) {
            $post->title = $values['title'];
            $post->slug = $values['slug'];
            $post->summary = $values['summary'];
            $post->content = $values['content'];
            $post->category = $values['categories'][0] ?? '';
            $post->categoriesJson = json_encode($values['categories'], JSON_THROW_ON_ERROR);
            $post->readTimeMinutes = $this->readTimeMinutes($values['content']);
            $post->updatedAt = new DateTimeImmutable();
            $this->clearDraft($post);
            $post->draftStatus = $values['status'];
        } else {
            $post->draftTitle = $values['title'];
            $post->draftSlug = $post->slug;
            $post->draftSummary = $values['summary'];
            $post->draftContent = $values['content'];
            $post->draftCategoriesJson = json_encode($values['categories'], JSON_THROW_ON_ERROR);
            $post->draftCategory = $values['categories'][0] ?? '';
            $post->draftStatus = $values['status'];
            $post->draftUpdatedAt = new DateTimeImmutable();
        }

        $this->posts->save($post);

        return ['postId' => $post->id, 'errors' => []];
    }

    /**
     * @param array{title: string, slug: string, summary: string, content: string, category: string, categories: list<string>, status: string, scheduleAt?: string} $input
     * @return array{post: array{id: int|null, title: string, slug: string, summary: string, content: string, category: string, status: 'DRAFT'|'PUBLISHED'|'SCHEDULED'}|null, errors: array<string, string>}
     */
    public function savePost(?int $id, array $input): array
    {
        $values = $this->normalize($input);
        $post = $id === null ? new Post() : $this->posts->find($id);
        if (!$post instanceof Post || $post->deletedAt !== null) {
            return ['post' => null, 'errors' => ['post' => 'This post could not be found.']];
        }

        $errors = $this->validate($values, $id, $post);
        if ($errors !== []) {
            return ['post' => null, 'errors' => $errors];
        }

        $post->title = $values['title'];
        $post->slug = $post->publishedAt !== null ? $post->slug : $values['slug'];
        $post->summary = $values['summary'];
        $post->content = $values['content'];
        $post->categoriesJson = json_encode($values['categories'], JSON_THROW_ON_ERROR);
        $post->category = $values['categories'][0] ?? '';
        $post->readTimeMinutes = $this->readTimeMinutes($values['content']);
        $post->updatedAt = new DateTimeImmutable();
        $post->publishedAt = match ($values['status']) {
            'PUBLISHED' => $post->publishedAt !== null && $post->publishedAt <= new DateTimeImmutable()
                ? $post->publishedAt
                : new DateTimeImmutable(),
            'SCHEDULED' => new DateTimeImmutable(
                $values['scheduleAt'],
                new \DateTimeZone($values['scheduleTimezone']),
            ),
            default => null,
        };
        $this->clearDraft($post);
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
     * @param array{title: string, slug: string, summary: string, content: string, category: string, categories: list<string>, status: string, scheduleAt?: string} $input
     * @return array{title: string, slug: string, summary: string, content: string, category: string, categories: list<string>, status: string}
     */
    private function normalize(array $input): array
    {
        $slug = trim(strtolower($input['slug']));
        $legacyCategory = trim($input['category']);
        $categories = $input['categories'] ?? ($legacyCategory === '' ? [] : [$legacyCategory]);

        return [
            'title' => trim($input['title']),
            'slug' => trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-'),
            'summary' => trim($input['summary']),
            'content' => trim($input['content']),
            'category' => $legacyCategory,
            'categories' => array_values(array_unique(array_filter(
                array_map('trim', $categories),
                static fn (string $name): bool => $name !== '',
            ))),
            'status' => strtoupper($input['status']),
            'scheduleAt' => trim((string) ($input['scheduleAt'] ?? '')),
            'scheduleTimezone' => trim((string) ($input['scheduleTimezone'] ?? date_default_timezone_get())),
        ];
    }

    /**
     * @param array{title: string, slug: string, summary: string, content: string, category: string, categories: list<string>, status: string, scheduleAt: string, scheduleTimezone: string} $values
     * @return array<string, string>
     */
    private function validate(array $values, ?int $id, Post $post): array
    {
        $errors = [];
        if ($values['title'] === '') {
            $errors['title'] = 'Enter a title.';
        }
        if ($values['content'] === '') {
            $errors['content'] = 'Add some Markdown content.';
        }
        if ($values['slug'] === '') {
            $errors['slug'] = 'Enter a valid slug.';
        }
        if ($values['slug'] !== '' && $this->posts->existsBy(['slug' => $values['slug']])) {
            $existing = $this->posts->findOneBy(['slug' => $values['slug']]);
            if (!$existing instanceof Post || $existing->id !== $id) {
                $errors['slug'] = 'That slug is already in use.';
            }
        }
        if (!in_array($values['status'], ['DRAFT', 'PUBLISHED', 'SCHEDULED'], true)) {
            $errors['status'] = 'Choose Draft, Published, or Scheduled.';
        }
        if ($values['status'] === 'SCHEDULED') {
            try {
                $timezone = new \DateTimeZone($values['scheduleTimezone']);
                $scheduledAt = new DateTimeImmutable($values['scheduleAt'], $timezone);
                if ($values['scheduleAt'] === '' || $scheduledAt <= new DateTimeImmutable()) {
                    $errors['scheduleAt'] = 'Choose a date and time in the future.';
                }
            } catch (\Throwable) {
                $errors['scheduleAt'] = 'Choose a valid date, time, and timezone.';
            }
        }
        if ($post->publishedAt !== null && $post->slug !== $values['slug']) {
            $errors['slug'] = 'A published post’s slug cannot be changed.';
        }
        foreach ($values['categories'] as $name) {
            $category = $this->categories->findOneBy(['name' => $name]);
            if (!$category instanceof \App\Blog\Entity\Category || $category->status !== 'ACTIVE') {
                $errors['categories'] = 'Choose only active categories.';
                break;
            }
        }

        return $errors;
    }

    private function readTimeMinutes(string $content): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($content)) / 200));
    }

    private function clearDraft(Post $post): void
    {
        $post->draftTitle = null;
        $post->draftSlug = null;
        $post->draftSummary = null;
        $post->draftContent = null;
        $post->draftCategoriesJson = null;
        $post->draftCategory = null;
        $post->draftStatus = null;
        $post->draftUpdatedAt = null;
    }

    /**
     * @return list<string>
     */
    private function categoryNames(Post $post, bool $preferDraft = false): array
    {
        if ($preferDraft && $post->draftCategoriesJson !== null) {
            $decoded = json_decode($post->draftCategoriesJson, true);
            if (is_array($decoded)) {
                return array_values(array_filter($decoded, 'is_string'));
            }
        }

        $decoded = json_decode($post->categoriesJson, true);
        if (is_array($decoded)) {
            $names = array_values(array_filter($decoded, 'is_string'));
            if ($names !== []) {
                return $names;
            }
        }

        return trim($post->category) === '' ? [] : [trim($post->category)];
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
