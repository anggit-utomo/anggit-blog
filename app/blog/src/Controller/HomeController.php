<?php

declare(strict_types=1);

namespace App\Blog\Controller;

use App\Blog\Service\PostService;
use Marko\Inertia\Inertia;
use Marko\Routing\Attributes\Get;
use Marko\Routing\Http\Request;
use Marko\Routing\Http\Response;

class HomeController
{
    public function __construct(
        protected Inertia $inertia,
        protected PostService $posts,
    ) {}

    #[Get("/")]
    public function index(Request $request): Response
    {
        return $this->inertia->render($request, "Index", [
            "posts" => $this->posts->latestPublished(),
        ]);
    }
}
