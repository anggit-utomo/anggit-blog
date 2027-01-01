<?php

declare(strict_types=1);

namespace App\Blog\Controller;

use App\Blog\Service\PostService;
use App\Blog\Service\CommentManagementServiceInterface;
use App\Blog\Service\PageViewServiceInterface;
use App\Blog\Service\SubscriberService;
use App\Blog\Service\PostAudioServiceInterface;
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
        private PageViewServiceInterface $views,
        private SubscriberService $subscribers,
        private PostAudioServiceInterface $audio,
    ) {}

    #[Get('/blog', name: 'blog.index')]
    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->input('page', 1));
        $result = $this->posts->paginatedPublished($page, 12);

        return $this->inertia->render($request, 'Blog/Index', [
            'posts' => $result['items'],
            'pagination' => $result['meta'],
        ]);
    }

    #[Get('/blog/{slug}', name: 'blog.show')]
    public function show(Request $request, string $slug): Response
    {
        $post = $this->posts->publishedBySlug($slug);

        if ($post === null) {
            throw HttpException::notFound();
        }
        $this->views->record((int) $post['id']);
        $audioStatus = $this->audio->ensureQueued((int) $post['id']);

        return $this->inertia->render($request, 'Blog/Show', [
            'post' => $post,
            'audioStatus' => $audioStatus,
            'audioUrl' => $audioStatus === 'READY' ? '/blog/' . rawurlencode($slug) . '/audio' : null,
            'comments' => $this->comments->forPost((int) $post['id']),
            'commentResult' => (string) $request->input('comment', ''),
        ]);
    }

    #[Get('/blog/{slug}/audio', name: 'blog.audio')]
    public function articleAudio(Request $request, string $slug): Response
    {
        $post = $this->posts->publishedBySlug($slug);
        if ($post === null) {
            throw HttpException::notFound();
        }
        $audio = $this->audio->audioForPublishedPost((int) $post['id']);
        if ($audio === null) {
            throw HttpException::notFound();
        }
        return new Response($audio, 200, [
            'Content-Type' => 'audio/wav',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    #[Post('/newsletter/subscribe', name: 'newsletter.subscribe')]
    #[Middleware(RateLimitMiddleware::class)]
    #[RateLimit(maxAttempts: 5, decaySeconds: 3600, name: 'newsletter-subscribe-v1')]
    public function subscribe(Request $request): Response
    {
        if (!in_array($request->input('consent'), [true, 1, '1', 'on'], true)) {
            return Response::redirect('/?newsletter=consent-required');
        }
        $host = $request->host() ?? 'localhost';
        $baseUrl = $request->scheme() . '://' . $host;
        try {
            $valid = $this->subscribers->subscribe((string) $request->input('email', ''), $baseUrl);
        } catch (\Throwable) {
            $valid = false;
        }
        return Response::redirect('/?newsletter=' . ($valid ? 'check-email' : 'error'));
    }

    #[Get('/newsletter/confirm/{token}', name: 'newsletter.confirm')]
    public function confirmSubscription(Request $request, string $token): Response
    {
        return Response::redirect('/?newsletter=' . ($this->subscribers->confirm($token) ? 'confirmed' : 'invalid'));
    }

    #[Get('/newsletter/unsubscribe/{token}', name: 'newsletter.unsubscribe')]
    public function unsubscribe(Request $request, string $token): Response
    {
        return Response::redirect('/?newsletter=' . ($this->subscribers->unsubscribe($token) ? 'unsubscribed' : 'invalid'));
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
