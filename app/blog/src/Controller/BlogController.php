<?php

declare(strict_types=1);

namespace App\Blog\Controller;

use App\Blog\Service\PostService;
use App\Blog\Service\CommentManagementServiceInterface;
use Marko\RateLimiter\Attributes\RateLimit;
use Marko\RateLimiter\Middleware\RateLimitMiddleware;
use Marko\Inertia\Inertia;
use Marko\Routing\Attributes\Get;
use Marko\Routing\Attributes\Post;
use Marko\Routing\Attributes\Middleware;
use Marko\Routing\Exceptions\HttpException;
use Marko\Routing\Http\Request;
use Marko\Routing\Http\Response;

final readonly class BlogController
{
    public function __construct(
        private Inertia $inertia,
        private PostService $posts,
        private CommentManagementServiceInterface $comments,
    ) {}

    #[Get('/blog', name: 'blog.index')]
    public function index(Request $request): Response
    {
        return $this->inertia->render($request, 'Blog/Index', [
            'posts' => $this->posts->allPublished(),
        ]);
    }

    #[Get('/blog/{slug}', name: 'blog.show')]
    public function show(Request $request, string $slug): Response
    {
        $post = $this->posts->publishedBySlug($slug);

        if ($post === null) {
            throw HttpException::notFound();
        }

        return $this->inertia->render($request, 'Blog/Show', [
            'post' => $post,
            'comments' => $this->comments->forPost((int) $post['id']),
            'commentResult' => (string) $request->input('comment', ''),
        ]);
    }

    #[Post('/blog/{slug}/comments', name: 'blog.comments.store')]
    #[Middleware(RateLimitMiddleware::class)]
    #[RateLimit(maxAttempts: 5, decaySeconds: 3600, name: 'public-comments-v2')]
    public function storeComment(Request $request, string $slug): Response
    {
        $post = $this->posts->publishedBySlug($slug);
        if ($post === null) {
            throw HttpException::notFound();
        }

        $result = $this->comments->submit(
            (int) $post['id'],
            (string) $request->input('nickname', ''),
            (string) $request->input('content', ''),
            (string) $request->input('website', ''),
        );
        $state = $result['success'] ? 'submitted' : 'invalid';

        return Response::redirect('/blog/' . rawurlencode($slug) . '?comment=' . $state);
    }
}
