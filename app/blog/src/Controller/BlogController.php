<?php

declare(strict_types=1);

namespace App\Blog\Controller;

use App\Blog\Service\PostService;
use Marko\Inertia\Inertia;
use Marko\Routing\Attributes\Get;
use Marko\Routing\Exceptions\HttpException;
use Marko\Routing\Http\Request;
use Marko\Routing\Http\Response;

final readonly class BlogController
{
    public function __construct(
        private Inertia $inertia,
        private PostService $posts,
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
        ]);
    }
}
