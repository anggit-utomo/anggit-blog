<?php

declare(strict_types=1);

use App\Blog\Entity\Post;
use App\Blog\Entity\Category;
use App\Blog\Service\CategoryManagementService;
use App\Blog\Repository\CategoryRepository;
use App\Blog\Repository\PostRepository;
use App\Blog\Service\PostManagementService;
use DateTimeImmutable;
use Marko\Database\Entity\Entity;
use Marko\Database\Entity\EntityCollection;

function categoryRepositoryFixture(array $names = []): CategoryRepository
{
    return new class($names) extends CategoryRepository {
        /** @var list<Category> */
        private array $items = [];

        public function __construct(array $names)
        {
            foreach ($names as $index => $name) {
                $category = new Category();
                $category->id = $index + 1;
                $category->name = $name;
                $category->slug = strtolower($name);
                $category->status = 'ACTIVE';
                $this->items[] = $category;
            }
        }

        public function findAll(): EntityCollection
        {
            return new EntityCollection($this->items);
        }

        public function existsBy(array $criteria): bool
        {
            return $this->findOneBy($criteria) instanceof Category;
        }

        public function find(int|string $id): ?Entity
        {
            foreach ($this->items as $category) {
                if ($category->id === (int) $id) {
                    return $category;
                }
            }

            return null;
        }

        public function findOneBy(array $criteria): ?Entity
        {
            foreach ($this->items as $category) {
                if (
                    (!isset($criteria['name']) || $criteria['name'] === $category->name)
                    && (!isset($criteria['slug']) || $criteria['slug'] === $category->slug)
                ) {
                    return $category;
                }
            }

            return null;
        }

        public function save(Entity $entity): void
        {
            if (!$entity instanceof Category) {
                return;
            }
            foreach ($this->items as $index => $item) {
                if ($item->id === $entity->id || $item->name === $entity->name) {
                    $this->items[$index] = $entity;
                    return;
                }
            }
            $entity->id ??= count($this->items) + 1;
            $this->items[] = $entity;
        }
    };
}

it('lists active drafts and published posts newest-updated first', function (): void {
    $published = new Post();
    $published->id = 1;
    $published->title = 'Published note';
    $published->slug = 'published-note';
    $published->content = 'Content';
    $published->category = 'PHP';
    $published->summary = 'A published note.';
    $published->readTimeMinutes = 1;
    $published->publishedAt = new DateTimeImmutable('2026-12-10');
    $published->updatedAt = null;

    $draft = new Post();
    $draft->id = 2;
    $draft->title = 'Private draft';
    $draft->slug = 'private-draft';
    $draft->content = 'Draft content';
    $draft->category = '';
    $draft->summary = '';
    $draft->readTimeMinutes = 1;
    $draft->updatedAt = new DateTimeImmutable('2026-12-13 10:00');

    $scheduled = new Post();
    $scheduled->id = 4;
    $scheduled->title = 'Future post';
    $scheduled->slug = 'future-post';
    $scheduled->content = 'Future content';
    $scheduled->category = '';
    $scheduled->summary = '';
    $scheduled->readTimeMinutes = 1;
    $scheduled->publishedAt = new DateTimeImmutable('2099-01-01');
    $scheduled->updatedAt = new DateTimeImmutable('2026-12-14 10:00');

    $trashed = new Post();
    $trashed->id = 3;
    $trashed->title = 'Deleted note';
    $trashed->slug = 'deleted-note';
    $trashed->content = 'Deleted content';
    $trashed->category = '';
    $trashed->summary = '';
    $trashed->readTimeMinutes = 1;
    $trashed->updatedAt = new DateTimeImmutable('2026-12-14 10:00');
    $trashed->deletedAt = new DateTimeImmutable('2026-12-15');

    $repository = new class([$published, $draft, $scheduled, $trashed]) extends PostRepository {
        /**
         * @param list<Post> $posts
         */
        public function __construct(private array $posts) {}

        public function findAll(): EntityCollection
        {
            return new EntityCollection($this->posts);
        }
    };

    $result = (new PostManagementService($repository, categoryRepositoryFixture()))->allPosts();

    expect($result)->toHaveCount(3)
        ->and($result[0]['title'])->toBe('Future post')
        ->and($result[0]['status'])->toBe('SCHEDULED')
        ->and($result[1]['title'])->toBe('Private draft')
        ->and($result[1]['status'])->toBe('DRAFT')
        ->and($result[2]['title'])->toBe('Published note')
        ->and($result[2]['categories'])->toBe(['PHP'])
        ->and($result[2]['updatedAt'])->toBe('2026-12-10 00:00')
        ->and($result[2]['status'])->toBe('PUBLISHED');
});

it('archives a category and reassigns posts to remaining categories or Uncategorized', function (): void {
    $kubernetes = new Post();
    $kubernetes->id = 1;
    $kubernetes->title = 'Multi-category';
    $kubernetes->slug = 'multi-category';
    $kubernetes->content = 'Content';
    $kubernetes->summary = '';
    $kubernetes->category = 'Kubernetes';
    $kubernetes->categoriesJson = '["Kubernetes","PHP"]';
    $kubernetes->readTimeMinutes = 1;

    $onlyKubernetes = new Post();
    $onlyKubernetes->id = 2;
    $onlyKubernetes->title = 'Single category';
    $onlyKubernetes->slug = 'single-category';
    $onlyKubernetes->content = 'Content';
    $onlyKubernetes->summary = '';
    $onlyKubernetes->category = 'Kubernetes';
    $onlyKubernetes->categoriesJson = '["Kubernetes"]';
    $onlyKubernetes->readTimeMinutes = 1;

    $postRepository = new class([$kubernetes, $onlyKubernetes]) extends PostRepository {
        /** @param list<Post> $posts */
        public function __construct(private array $posts) {}

        public function findAll(): EntityCollection
        {
            return new EntityCollection($this->posts);
        }

        public function save(Entity $entity): void
        {
            if (!$entity instanceof Post) {
                return;
            }
            foreach ($this->posts as $index => $post) {
                if ($post->id === $entity->id) {
                    $this->posts[$index] = $entity;
                }
            }
        }
    };
    $categoryRepository = categoryRepositoryFixture(['Kubernetes', 'PHP']);
    $service = new CategoryManagementService($categoryRepository, $postRepository);

    expect($service->archiveCategory(1))->toBe(['error' => null])
        ->and($kubernetes->categoriesJson)->toBe('["PHP"]')
        ->and($kubernetes->category)->toBe('PHP')
        ->and($onlyKubernetes->categoriesJson)->toBe('["Uncategorized"]')
        ->and($onlyKubernetes->category)->toBe('Uncategorized')
        ->and($categoryRepository->find(1)->status)->toBe('ARCHIVED')
        ->and($service->unarchiveCategory(1))->toBe(['error' => null])
        ->and($categoryRepository->find(1)->status)->toBe('ACTIVE');
});

it('moves posts into Trash and restores them without deleting the record', function (): void {
    $post = new Post();
    $post->id = 12;
    $post->title = 'Recoverable post';
    $post->slug = 'recoverable-post';
    $post->content = 'Content';
    $post->summary = '';
    $post->category = '';
    $post->readTimeMinutes = 1;

    $repository = new class($post) extends PostRepository {
        public function __construct(private Post $post) {}

        public function find(int|string $id): ?Entity
        {
            return $this->post->id === (int) $id ? $this->post : null;
        }

        public function findAll(): EntityCollection
        {
            return new EntityCollection([$this->post]);
        }

        public function save(Entity $entity): void
        {
            if ($entity instanceof Post) {
                $this->post = $entity;
            }
        }
    };
    $service = new PostManagementService($repository, categoryRepositoryFixture());

    expect($service->trashPost(12))->toBeTrue()
        ->and($service->allPosts())->toBe([])
        ->and($service->trashedPosts())->toHaveCount(1)
        ->and($service->restorePost(12))->toBeTrue()
        ->and($service->trashedPosts())->toBe([])
        ->and($service->allPosts())->toHaveCount(1);
});

it('autosaves edits to a published post privately until explicit save', function (): void {
    $published = new Post();
    $published->id = 9;
    $published->title = 'Live title';
    $published->slug = 'live-title';
    $published->summary = 'Live summary';
    $published->content = 'Live content';
    $published->category = 'PHP';
    $published->readTimeMinutes = 1;
    $published->publishedAt = new DateTimeImmutable('2026-12-10');
    $published->updatedAt = new DateTimeImmutable('2026-12-10');

    $repository = new class($published) extends PostRepository {
        public function __construct(private Post $post) {}

        public function find(int|string $id): ?Entity
        {
            return $this->post->id === (int) $id ? $this->post : null;
        }

        public function existsBy(array $criteria): bool
        {
            return ($criteria['slug'] ?? null) === $this->post->slug;
        }

        public function findOneBy(array $criteria): ?Entity
        {
            return $this->existsBy($criteria) ? $this->post : null;
        }

        public function save(Entity $entity): void
        {
            $this->post = $entity;
        }
    };
    $service = new PostManagementService($repository, categoryRepositoryFixture(['PHP']));
    $input = [
        'title' => 'Private edited title',
        'slug' => 'live-title',
        'summary' => 'Private edited summary',
        'content' => 'Private edited content',
        'category' => 'PHP',
        'categories' => ['PHP'],
        'status' => 'PUBLISHED',
    ];

    expect($service->autosavePost(9, $input))->toBe(['postId' => 9, 'errors' => []])
        ->and($published->title)->toBe('Live title')
        ->and($published->content)->toBe('Live content')
        ->and($published->draftTitle)->toBe('Private edited title')
        ->and($service->postForEditor(9)['title'])->toBe('Private edited title');

    $saved = $service->savePost(9, $input);

    expect($saved['errors'])->toBe([])
        ->and($published->title)->toBe('Private edited title')
        ->and($published->content)->toBe('Private edited content')
        ->and($published->draftTitle)->toBeNull()
        ->and($published->draftUpdatedAt)->toBeNull();
});

it('schedules a post for a future time and rejects past schedule times', function (): void {
    $repository = new class extends PostRepository {
        private ?Post $post = null;

        public function __construct() {}

        public function find(int|string $id): ?Entity
        {
            return $this->post;
        }

        public function findAll(): EntityCollection
        {
            return new EntityCollection($this->post === null ? [] : [$this->post]);
        }

        public function existsBy(array $criteria): bool
        {
            return false;
        }

        public function findOneBy(array $criteria): ?Entity
        {
            return null;
        }

        public function save(Entity $entity): void
        {
            if ($entity instanceof Post) {
                $entity->id ??= 1;
                $this->post = $entity;
            }
        }
    };
    $service = new PostManagementService($repository, categoryRepositoryFixture());
    $input = [
        'title' => 'Scheduled note',
        'slug' => 'scheduled-note',
        'summary' => '',
        'content' => 'Future content',
        'category' => '',
        'categories' => [],
        'status' => 'SCHEDULED',
        'scheduleAt' => '2099-01-01T12:00',
        'scheduleTimezone' => 'America/New_York',
    ];

    $saved = $service->savePost(null, $input);
    $invalid = $service->savePost(null, [...$input, 'scheduleAt' => '2000-01-01T00:00']);

    expect($saved['errors'])->toBe([])
        ->and($saved['post']['status'])->toBe('SCHEDULED')
        ->and($service->postForEditor(1)['scheduleAt'])->toBe('2099-01-01T12:00:00-05:00')
        ->and($invalid['errors'])->toHaveKey('scheduleAt');
});
