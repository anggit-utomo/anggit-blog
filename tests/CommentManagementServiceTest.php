<?php

declare(strict_types=1);

use App\Blog\Entity\Comment;
use App\Blog\Entity\Post;
use App\Blog\Repository\CommentRepository;
use App\Blog\Repository\PostRepository;
use App\Blog\Service\CommentManagementService;
use DateTimeImmutable;
use Marko\Database\Entity\Entity;
use Marko\Database\Entity\EntityCollection;

it('keeps submissions pending, ignores honeypot submissions, and moderates comments', function (): void {
    $post = new Post();
    $post->id = 1;
    $post->title = 'Published post';
    $post->slug = 'published-post';
    $post->content = 'Body';
    $post->category = '';
    $post->summary = '';
    $post->readTimeMinutes = 1;
    $post->publishedAt = new DateTimeImmutable('-1 hour');

    $posts = new class($post) extends PostRepository {
        public function __construct(private Post $post) {}

        public function find(int|string $id): ?Entity
        {
            return $this->post->id === (int) $id ? $this->post : null;
        }
    };
    $comments = new class extends CommentRepository {
        /** @var list<Comment> */
        private array $items = [];

        public function __construct() {}

        public function findAll(): EntityCollection
        {
            return new EntityCollection($this->items);
        }

        public function find(int|string $id): ?Entity
        {
            foreach ($this->items as $comment) {
                if ($comment->id === (int) $id) {
                    return $comment;
                }
            }

            return null;
        }

        public function save(Entity $entity): void
        {
            if (!$entity instanceof Comment) {
                return;
            }
            if ($entity->id === null) {
                $entity->id = count($this->items) + 1;
                $this->items[] = $entity;
                return;
            }
            foreach ($this->items as $index => $item) {
                if ($item->id === $entity->id) {
                    $this->items[$index] = $entity;
                }
            }
        }
    };
    $service = new CommentManagementService($comments, $posts);

    expect($service->submit(1, 'Reader', 'Hello **there**'))->toBe(['success' => true, 'error' => null])
        ->and($service->submit(1, 'Bot', 'spam', 'filled'))->toBe(['success' => true, 'error' => null])
        ->and($service->allComments())->toHaveCount(1)
        ->and($service->forPost(1))->toBe([])
        ->and($service->moderate(1, 'APPROVED'))->toBeTrue()
        ->and($service->forPost(1)[0]['content'])->toBe('Hello **there**')
        ->and($service->moderate(1, 'REJECTED'))->toBeTrue()
        ->and($service->forPost(1))->toBe([]);
});

it('rejects invalid comments and submissions for unpublished posts', function (): void {
    $post = new Post();
    $post->id = 1;
    $post->title = 'Draft post';
    $post->slug = 'draft-post';
    $post->content = 'Body';
    $post->category = '';
    $post->summary = '';
    $post->readTimeMinutes = 1;

    $posts = new class($post) extends PostRepository {
        public function __construct(private Post $post) {}

        public function find(int|string $id): ?Entity
        {
            return $this->post;
        }
    };
    $comments = new class extends CommentRepository {
        public function __construct() {}

        public function findAll(): EntityCollection
        {
            return new EntityCollection([]);
        }
    };
    $service = new CommentManagementService($comments, $posts);

    expect($service->submit(1, 'x', 'too short')['success'])->toBeFalse()
        ->and($service->submit(1, 'Reader', 'Hello')['success'])->toBeFalse();
});
