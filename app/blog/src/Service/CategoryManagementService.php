<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Category;
use App\Blog\Entity\Post;
use App\Blog\Repository\CategoryRepository;
use App\Blog\Repository\PostRepository;

final readonly class CategoryManagementService
{
    public function __construct(
        private CategoryRepository $categories,
        private PostRepository $posts,
    ) {}

    /**
     * @return list<array{id: int|null, name: string, slug: string, status: 'ACTIVE'|'ARCHIVED', postCount: int}>
     */
    public function allCategories(): array
    {
        $this->importLegacyCategories();
        $counts = [];
        foreach ($this->posts->findAll() as $post) {
            if (!$post instanceof Post || $post->deletedAt !== null) {
                continue;
            }
            foreach ($this->postCategories($post) as $name) {
                $counts[$name] = ($counts[$name] ?? 0) + 1;
            }
        }

        $items = [];
        foreach ($this->categories->findAll() as $category) {
            if (!$category instanceof Category) {
                continue;
            }
            $items[] = [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'status' => $category->status === 'ACTIVE' ? 'ACTIVE' : 'ARCHIVED',
                'postCount' => $counts[$category->name] ?? 0,
            ];
        }

        usort($items, static fn (array $a, array $b): int => [$a['status'], strtolower($a['name'])] <=> [$b['status'], strtolower($b['name'])]);

        return $items;
    }

    /**
     * @return list<array{id: int|null, name: string, slug: string, status: 'ACTIVE'}>
     */
    public function activeCategories(): array
    {
        return array_values(array_map(
            static fn (array $category): array => [
                'id' => $category['id'],
                'name' => $category['name'],
                'slug' => $category['slug'],
                'status' => 'ACTIVE',
            ],
            array_filter($this->allCategories(), static fn (array $category): bool => $category['status'] === 'ACTIVE'),
        ));
    }

    /**
     * @return array{category: array{id: int|null, name: string, slug: string, status: 'ACTIVE'}|null, error: string|null}
     */
    public function createCategory(string $name): array
    {
        $name = trim($name);
        if ($name === '') {
            return ['category' => null, 'error' => 'Enter a category name.'];
        }
        if ($this->categories->existsBy(['name' => $name])) {
            return ['category' => null, 'error' => 'That category already exists.'];
        }

        $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        if ($baseSlug === '') {
            return ['category' => null, 'error' => 'Enter a category name containing letters or numbers.'];
        }
        $slug = $baseSlug;
        $suffix = 2;
        while ($this->categories->existsBy(['slug' => $slug])) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        $category = new Category();
        $category->name = $name;
        $category->slug = $slug;
        $category->status = 'ACTIVE';
        $this->categories->save($category);

        return [
            'category' => ['id' => $category->id, 'name' => $name, 'slug' => $slug, 'status' => 'ACTIVE'],
            'error' => null,
        ];
    }

    /**
     * @return array{error: string|null}
     */
    public function archiveCategory(int $id): array
    {
        $category = $this->categories->find($id);
        if (!$category instanceof Category || $category->status !== 'ACTIVE') {
            return ['error' => 'Active category not found.'];
        }

        $this->importLegacyCategories();
        $category->status = 'ARCHIVED';
        $this->categories->save($category);

        $uncategorized = $this->activeCategoryByName('Uncategorized');
        if (!$uncategorized instanceof Category) {
            $this->createCategory('Uncategorized');
            $uncategorized = $this->activeCategoryByName('Uncategorized');
        }

        foreach ($this->posts->findAll() as $post) {
            if (!$post instanceof Post) {
                continue;
            }

            $names = array_values(array_filter(
                $this->postCategories($post),
                static fn (string $name): bool => $name !== $category->name,
            ));
            $draftNames = $post->draftCategoriesJson !== null
                ? json_decode($post->draftCategoriesJson, true)
                : [];
            if (!is_array($draftNames)) {
                $draftNames = [];
            }
            $draftNames = array_values(array_filter(
                $draftNames,
                static fn (mixed $name): bool => is_string($name) && $name !== $category->name,
            ));
            $hasLiveAssignment = count($names) !== count($this->postCategories($post));
            $hasDraftAssignment = $post->draftCategoriesJson !== null
                && count($draftNames) !== count(json_decode($post->draftCategoriesJson, true) ?: []);
            if (!$hasLiveAssignment && !$hasDraftAssignment) {
                continue;
            }
            if ($hasLiveAssignment && $names === [] && $uncategorized instanceof Category) {
                $names = [$uncategorized->name];
            }
            if ($hasDraftAssignment && $draftNames === [] && $uncategorized instanceof Category) {
                $draftNames = [$uncategorized->name];
            }

            if ($hasLiveAssignment) {
                $post->categoriesJson = json_encode($names, JSON_THROW_ON_ERROR);
                $post->category = $names[0] ?? '';
            }
            if ($hasDraftAssignment) {
                $post->draftCategoriesJson = json_encode($draftNames, JSON_THROW_ON_ERROR);
                $post->draftCategory = $draftNames[0] ?? '';
            }
            $post->updatedAt = new \DateTimeImmutable();
            $this->posts->save($post);
        }

        return ['error' => null];
    }

    /**
     * @return array{error: string|null}
     */
    public function unarchiveCategory(int $id): array
    {
        $category = $this->categories->find($id);
        if (!$category instanceof Category || $category->status !== 'ARCHIVED') {
            return ['error' => 'Archived category not found.'];
        }

        $category->status = 'ACTIVE';
        $this->categories->save($category);

        return ['error' => null];
    }

    private function importLegacyCategories(): void
    {
        foreach ($this->posts->findAll() as $post) {
            if (!$post instanceof Post) {
                continue;
            }
            foreach ($this->postCategories($post) as $name) {
                if (!$this->categories->existsBy(['name' => $name])) {
                    $this->createCategory($name);
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function postCategories(Post $post): array
    {
        $decoded = json_decode($post->categoriesJson, true);
        if (is_array($decoded)) {
            $names = array_values(array_filter($decoded, 'is_string'));
            if ($names !== []) {
                return $names;
            }
        }

        return trim($post->category) === '' ? [] : [trim($post->category)];
    }

    private function activeCategoryByName(string $name): ?Category
    {
        $category = $this->categories->findOneBy(['name' => $name]);

        return $category instanceof Category && $category->status === 'ACTIVE' ? $category : null;
    }
}
