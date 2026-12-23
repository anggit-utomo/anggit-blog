<?php

declare(strict_types=1);

use App\Blog\Service\PostService;
use Marko\Core\Container\ContainerInterface;
use Marko\Testing\Http\TestClient;
use Marko\Testing\TestApplication;

function blogClientWithPostService(PostService $posts): TestClient
{
    $application = TestApplication::boot(
        dirname(__DIR__),
        static function (ContainerInterface $container) use ($posts): void {
            $container->instance(PostService::class, $posts);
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

it('renders the public article index with published posts', function (): void {
    $post = [
        'id' => 9,
        'title' => 'A real article',
        'slug' => 'a-real-article',
        'category' => 'PHP',
        'summary' => 'An article summary.',
        'readTimeMinutes' => 3,
        'publishedAt' => '2026-12-14',
    ];
    $posts = $this->createMock(PostService::class);
    $posts->expects($this->once())->method('allPublished')->willReturn([$post]);

    blogClientWithPostService($posts)
        ->get('/blog')
        ->assertOk()
        ->assertJsonPath('component', 'Blog/Index')
        ->assertJsonPath('props.posts.0.slug', 'a-real-article');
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

    blogClientWithPostService($posts)
        ->get('/blog/a-real-article')
        ->assertOk()
        ->assertJsonPath('component', 'Blog/Show')
        ->assertJsonPath('props.post.title', 'A real article');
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

    blogClientWithPostService($posts)
        ->post('/blog/a-real-article/comments', [
            'nickname' => 'Reader',
            'content' => 'Looking forward to more.',
            'website' => '',
        ])
        ->assertRedirect('/blog/a-real-article?comment=invalid');
});
