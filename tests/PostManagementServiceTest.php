<?php

declare(strict_types=1);

use App\Blog\Entity\Post;
use App\Blog\Repository\PostRepository;
use App\Blog\Service\PostManagementService;
use DateTimeImmutable;
use Marko\Database\Entity\EntityCollection;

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

    $result = (new PostManagementService($repository))->allPosts();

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
