<?php

declare(strict_types=1);

use App\Blog\Service\PostService;
use App\Blog\Entity\Comment;
use App\Blog\Entity\Post;
use App\Blog\Repository\CommentRepositoryInterface;
use App\Blog\Repository\PostRepository;
use App\Blog\Service\CommentManagementService;
use App\Blog\Service\CommentManagementServiceInterface;
use App\Blog\Service\PageViewServiceInterface;
use App\Blog\Service\PostAudioServiceInterface;
use DateTimeImmutable;
use Marko\Database\Entity\Entity;
use Marko\Database\Entity\EntityCollection;
use Marko\Core\Container\ContainerInterface;
use Marko\Testing\Http\TestClient;
use Marko\Testing\TestApplication;

function blogClientWithPostService(
    PostService $posts,
    ?CommentManagementServiceInterface $comments = null,
): TestClient
{
    $application = TestApplication::boot(
        dirname(__DIR__),
        static function (ContainerInterface $container) use ($posts, $comments): void {
            $container->instance(PostService::class, $posts);
            $views = new class implements PageViewServiceInterface {
                public function record(int $postId): void {}
                public function summary(int $days = 30): array
                {
                    return ['range' => (string) $days, 'total' => 0, 'previousTotal' => 0, 'topPosts' => [], 'daily' => []];
                }
            };
            $container->instance(PageViewServiceInterface::class, $views);
            $audio = new class implements PostAudioServiceInterface {
                public function ensureQueued(int $postId): string { return 'PENDING'; }
                public function regenerate(int $postId): string { return 'PENDING'; }
                public function generate(int $postId, string $contentHash): void {}
                public function audioForPublishedPost(int $postId): ?string { return null; }
            };
            $container->instance(PostAudioServiceInterface::class, $audio);
            $container->instance(
                CommentManagementServiceInterface::class,
                $comments ?? new class implements CommentManagementServiceInterface {
                    public function forPost(int $postId, string $status = 'APPROVED'): array
                    {
                        return [];
                    }

                    public function allComments(?string $status = null): array
                    {
                        return [];
                    }

                    public function submit(int $postId, string $nickname, string $content, string $honeypot = ''): array
                    {
                        return ['success' => true, 'error' => null];
                    }

                    public function moderate(int $id, string $status): bool
                    {
                        return true;
                    }
                },
            );
        },
    );

    return (new TestClient($application))->withHeader('X-Inertia', 'true');
}

it('renders the home page with the latest published posts', function (): void {
    $posts = $this->createMock(PostService::class);
    $posts->expects($this->once())->method('latestPublished')->with(5)->willReturn([]);

    blogClientWithPostService($posts)
        ->get('/')
        ->assertOk()
        ->assertJsonPath('component', 'Index')
        ->assertJsonPath('props.posts', []);
});

it('saves a comment as pending and displays it publicly only after approval', function (): void {
    $post = new Post();
    $post->id = 91;
    $post->title = 'A real article';
    $post->slug = 'a-real-article';
    $post->content = 'Body';
    $post->category = 'PHP';
    $post->summary = 'Summary';
    $post->readTimeMinutes = 1;
    $post->publishedAt = new DateTimeImmutable('-1 day');
    $post->updatedAt = new DateTimeImmutable('-1 day');

    $postRepository = new class($post) extends PostRepository {
        public function __construct(private Post $post) {}

        public function find(int|string $id): ?Entity
        {
            return $this->post->id === (int) $id ? $this->post : null;
        }
    };
    $commentRepository = new class implements CommentRepositoryInterface {
        /** @var list<Comment> */
        private array $items = [];

        public function find(int|string $id): ?Entity
        {
            foreach ($this->items as $comment) {
                if ($comment->id === (int) $id) {
                    return $comment;
                }
            }

            return null;
        }

        public function findAll(): EntityCollection
        {
            return new EntityCollection($this->items);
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
    $comments = new CommentManagementService($commentRepository, $postRepository);
    $posts = $this->createMock(PostService::class);
    $posts->expects($this->exactly(3))
        ->method('publishedBySlug')
        ->with('a-real-article')
        ->willReturn([
        'id' => 91,
        'title' => 'A real article',
        'slug' => 'a-real-article',
        'category' => 'PHP',
        'categories' => ['PHP'],
        'summary' => 'Summary',
        'readTimeMinutes' => 1,
        'publishedAt' => '2026-12-22',
        'contentHtml' => '<p>Body</p>',
    ]);
    $client = blogClientWithPostService($posts, $comments)
        ->withServerVariables(['REMOTE_ADDR' => '192.0.2.' . random_int(1, 254)]);

    $client->post('/blog/a-real-article/comments', [
        'nickname' => 'Reader',
        'content' => 'A useful comment.',
        'website' => '',
    ])->assertRedirect('/blog/a-real-article?comment=submitted');

    expect($comments->allComments('PENDING'))->toHaveCount(1)
        ->and($comments->forPost(91))->toBe([]);
    $client->get('/blog/a-real-article')
        ->assertOk()
        ->assertJsonPath('props.comments', []);

    expect($comments->moderate(1, 'APPROVED'))->toBeTrue();
    $client->get('/blog/a-real-article')
        ->assertOk()
        ->assertJsonPath('props.comments.0.content', 'A useful comment.');
});

it('renders the public article index with paginated published posts', function (): void {
    $post = [
        'id' => 9,
        'title' => 'A real article',
        'slug' => 'a-real-article',
        'category' => 'PHP',
        'categories' => ['PHP'],
        'summary' => 'An article summary.',
        'readTimeMinutes' => 3,
        'publishedAt' => '2026-12-14',
    ];
    $meta = [
        'page' => 2,
        'perPage' => 12,
        'total' => 25,
        'totalPages' => 3,
        'hasPrevious' => true,
        'hasNext' => true,
    ];
    $posts = $this->createMock(PostService::class);
    $posts->expects($this->once())
        ->method('paginatedPublished')
        ->with(2, 12)
        ->willReturn(['items' => [$post], 'meta' => $meta]);

    blogClientWithPostService($posts)
        ->get('/blog?page=2')
        ->assertOk()
        ->assertJsonPath('component', 'Blog/Index')
        ->assertJsonPath('props.posts.0.slug', 'a-real-article')
        ->assertJsonPath('props.pagination.page', 2)
        ->assertJsonPath('props.pagination.totalPages', 3)
        ->assertJsonPath('props.pagination.hasNext', true);
});

it('renders a published post by slug', function (): void {
    $post = [
        'id' => 9,
        'title' => 'A real article',
        'slug' => 'a-real-article',
        'category' => 'PHP',
        'summary' => 'An article summary.',
        'readTimeMinutes' => 3,
        'publishedAt' => '2026-12-14',
        'contentHtml' => '<p>Article body.</p>',
    ];
    $posts = $this->createMock(PostService::class);
    $posts->expects($this->once())
        ->method('publishedBySlug')
        ->with('a-real-article')
        ->willReturn($post);
    $comments = $this->createMock(CommentManagementServiceInterface::class);
    $comments->expects($this->once())
        ->method('forPost')
        ->with(9)
        ->willReturn([]);

    blogClientWithPostService($posts, $comments)
        ->get('/blog/a-real-article')
        ->assertOk()
        ->assertJsonPath('component', 'Blog/Show')
        ->assertJsonPath('props.post.title', 'A real article')
        ->assertJsonPath('props.comments', []);
});

it('returns a not found response for an unpublished or missing slug', function (): void {
    $posts = $this->createMock(PostService::class);
    $posts->expects($this->once())
        ->method('publishedBySlug')
        ->with('not-published')
        ->willReturn(null);

    blogClientWithPostService($posts)
        ->get('/blog/not-published')
        ->assertNotFound();
});

it('accepts an account-free comment submission through the rate-limited route', function (): void {
    $posts = $this->createMock(PostService::class);
    $posts->expects($this->once())->method('publishedBySlug')->with('a-real-article')->willReturn([
        'id' => 9,
        'title' => 'A real article',
        'slug' => 'a-real-article',
        'category' => 'PHP',
        'summary' => 'An article summary.',
        'readTimeMinutes' => 3,
        'publishedAt' => '2026-12-14',
        'contentHtml' => '<p>Article body.</p>',
    ]);

    $comments = $this->createMock(CommentManagementServiceInterface::class);
    $comments->expects($this->once())
        ->method('submit')
        ->with(9, 'Reader', 'Looking forward to more.', '')
        ->willReturn(['success' => true, 'error' => null]);

    blogClientWithPostService($posts, $comments)
        ->withServerVariables(['REMOTE_ADDR' => '192.0.2.' . random_int(1, 254)])
        ->post('/blog/a-real-article/comments', [
            'nickname' => 'Reader',
            'content' => 'Looking forward to more.',
            'website' => '',
        ])
        ->assertRedirect('/blog/a-real-article?comment=submitted');
});
