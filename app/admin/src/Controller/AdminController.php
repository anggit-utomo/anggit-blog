<?php

declare(strict_types=1);

namespace App\Admin\Controller;

use App\Blog\Service\PostManagementService;
use Marko\AdminAuth\Middleware\AdminAuthMiddleware;
use Marko\AdminAuth\AdminGuardResolver;
use Marko\Inertia\Inertia;
use Marko\Routing\Attributes\Get;
use Marko\Routing\Attributes\Post;
use Marko\Routing\Attributes\Middleware;
use Marko\Routing\Exceptions\HttpException;
use Marko\Routing\Http\Request;
use Marko\Routing\Http\Response;

final readonly class AdminController
{
    public function __construct(
        private Inertia $inertia,
        private AdminGuardResolver $adminGuard,
        private PostManagementService $posts,
    ) {}

    #[Get('/admin/login', name: 'admin.login')]
    public function signIn(Request $request): Response
    {
        return $this->renderSignIn($request, []);
    }

    #[Get('/admin/sign-in', name: 'admin.sign-in')]
    public function signInPage(Request $request): Response
    {
        return $this->renderSignIn($request, []);
    }

    #[Post('/admin/login', name: 'admin.login.submit')]
    public function authenticate(Request $request): Response
    {
        return $this->attemptSignIn($request);
    }

    #[Post('/admin/sign-in', name: 'admin.sign-in.submit')]
    public function authenticateFromSignIn(Request $request): Response
    {
        return $this->attemptSignIn($request);
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderSignIn(Request $request, array $errors): Response
    {
        return $this->inertia->render($request, 'Admin/SignIn', ['errors' => $errors]);
    }

    private function attemptSignIn(Request $request): Response
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '' || !$this->adminGuard->guard()->attempt([
            'email' => $email,
            'password' => $password,
        ])) {
            return $this->renderSignIn($request, [
                'auth' => 'The email address or password is incorrect.',
            ])->withStatus(422);
        }

        return Response::redirect('/admin');
    }

    #[Get('/admin', name: 'admin.dashboard')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function dashboard(Request $request): Response
    {
        $posts = $this->posts->allPosts();
        $publishedCount = count(array_filter(
            $posts,
            static fn (array $post): bool => $post['status'] === 'PUBLISHED',
        ));
        $categories = [];

        foreach ($posts as $post) {
            array_push($categories, ...$post['categories']);
        }

        return $this->inertia->render($request, 'Admin/Dashboard', [
            'stats' => [
                'total' => count($posts),
                'published' => $publishedCount,
                'drafts' => count(array_filter(
                    $posts,
                    static fn (array $post): bool => $post['status'] === 'DRAFT',
                )),
                'scheduled' => count(array_filter(
                    $posts,
                    static fn (array $post): bool => $post['status'] === 'SCHEDULED',
                )),
            ],
            'categoriesCount' => count(array_unique($categories)),
            'recentPosts' => array_slice($posts, 0, 5),
        ]);
    }

    #[Get('/admin/posts', name: 'admin.posts.index')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function posts(Request $request): Response
    {
        return $this->inertia->render($request, 'Admin/Posts', [
            'posts' => $this->posts->allPosts(),
        ]);
    }

    #[Get('/admin/posts/create', name: 'admin.posts.create')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function createPost(Request $request): Response
    {
        return $this->renderPostEditor($request, null, [], []);
    }

    #[Get('/admin/posts/{id}/edit', name: 'admin.posts.edit')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function editPost(Request $request, int $id): Response
    {
        $post = $this->posts->postForEditor($id);

        if ($post === null) {
            throw HttpException::notFound();
        }

        return $this->renderPostEditor($request, $post, [], []);
    }

    #[Post('/admin/posts', name: 'admin.posts.store')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function storePost(Request $request): Response
    {
        return $this->savePost($request, null);
    }

    #[Post('/admin/posts/{id}', name: 'admin.posts.update')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function updatePost(Request $request, int $id): Response
    {
        return $this->savePost($request, $id);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $values
     */
    private function renderPostEditor(
        Request $request,
        ?array $post,
        array $errors,
        array $values,
    ): Response {
        return $this->inertia->render($request, 'Admin/PostEditor', [
            'post' => $post,
            'errors' => $errors,
            'values' => $values,
        ]);
    }

    private function savePost(Request $request, ?int $id): Response
    {
        $input = $request->input();
        $values = [
            'title' => (string) ($input['title'] ?? ''),
            'slug' => (string) ($input['slug'] ?? ''),
            'summary' => (string) ($input['summary'] ?? ''),
            'content' => (string) ($input['content'] ?? ''),
            'category' => (string) ($input['category'] ?? ''),
            'status' => (string) ($input['status'] ?? 'DRAFT'),
        ];
        $result = $this->posts->savePost($id, $values);

        if ($result['errors'] !== []) {
            return $this->renderPostEditor($request, $id === null ? null : $this->posts->postForEditor($id), $result['errors'], $values)
                ->withStatus(422);
        }

        return Response::redirect('/admin/posts/' . $result['post']['id'] . '/edit');
    }
}
