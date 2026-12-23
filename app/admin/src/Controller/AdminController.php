<?php

declare(strict_types=1);

namespace App\Admin\Controller;

use App\Blog\Service\PostManagementService;
use App\Blog\Service\CategoryManagementService;
use App\Blog\Service\CommentManagementServiceInterface;
use App\Blog\Service\SubscriberService;
use App\Blog\Service\PageViewServiceInterface;
use App\Blog\Service\PostAudioServiceInterface;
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
        private CategoryManagementService $categories,
        private CommentManagementServiceInterface $comments,
        private SubscriberService $subscribers,
        private PageViewServiceInterface $views,
        private PostAudioServiceInterface $audio,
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
        $activeCategories = array_filter(
            $this->categories->allCategories(),
            static fn (array $category): bool => $category['status'] === 'ACTIVE',
        );
        $pendingComments = $this->comments->allComments('PENDING');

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
            'categoriesCount' => count($activeCategories),
            'trashCount' => count($this->posts->trashedPosts()),
            'recentPosts' => array_slice($posts, 0, 5),
            'pendingComments' => count($pendingComments),
            'recentPendingComments' => array_slice($pendingComments, 0, 5),
            'views30d' => $this->views->summary(30)['total'],
        ]);
    }

    #[Get('/admin/subscribers', name: 'admin.subscribers.index')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function subscribers(Request $request): Response
    {
        $search = (string) $request->input('search', '');
        return $this->inertia->render($request, 'Admin/Subscribers', [
            ...$this->subscribers->listing($search),
            'search' => $search,
        ]);
    }

    #[Get('/admin/subscribers/export', name: 'admin.subscribers.export')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function exportSubscribers(Request $request): Response
    {
        return new Response($this->subscribers->exportCsv(), 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="subscribers.csv"',
        ]);
    }

    #[Post('/admin/subscribers/{id}/remove', name: 'admin.subscribers.remove')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function removeSubscriber(Request $request, int $id): Response
    {
        $this->subscribers->remove($id);
        return Response::redirect('/admin/subscribers');
    }

    #[Get('/admin/analytics', name: 'admin.analytics.index')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function analytics(Request $request): Response
    {
        $days = (int) $request->input('days', 30);
        return $this->inertia->render($request, 'Admin/Analytics', ['analytics' => $this->views->summary($days)]);
    }

    #[Get('/admin/posts', name: 'admin.posts.index')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function posts(Request $request): Response
    {
        return $this->inertia->render($request, 'Admin/Posts', [
            'posts' => $this->posts->allPosts(),
            'trashedPosts' => $this->posts->trashedPosts(),
            'view' => $request->input('view', 'all'),
            'categories' => $this->categories->activeCategories(),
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

    #[Get('/admin/categories', name: 'admin.categories.index')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function categories(Request $request): Response
    {
        return $this->inertia->render($request, 'Admin/Categories', [
            'categories' => $this->categories->allCategories(),
            'error' => (string) $request->input('error', ''),
        ]);
    }

    #[Get('/admin/comments', name: 'admin.comments.index')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function comments(Request $request): Response
    {
        $status = strtoupper((string) $request->input('status', 'PENDING'));
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true)) {
            $status = 'PENDING';
        }
        $allComments = $this->comments->allComments();

        return $this->inertia->render($request, 'Admin/Comments', [
            'comments' => array_values(array_filter(
                $allComments,
                static fn (array $comment): bool => $comment['status'] === $status,
            )),
            'status' => $status,
            'counts' => [
                'PENDING' => count(array_filter($allComments, static fn (array $comment): bool => $comment['status'] === 'PENDING')),
                'APPROVED' => count(array_filter($allComments, static fn (array $comment): bool => $comment['status'] === 'APPROVED')),
                'REJECTED' => count(array_filter($allComments, static fn (array $comment): bool => $comment['status'] === 'REJECTED')),
            ],
        ]);
    }

    #[Post('/admin/comments/{id}/approve', name: 'admin.comments.approve')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function approveComment(Request $request, int $id): Response
    {
        $this->comments->moderate($id, 'APPROVED');

        return Response::redirect('/admin/comments');
    }

    #[Post('/admin/comments/{id}/reject', name: 'admin.comments.reject')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function rejectComment(Request $request, int $id): Response
    {
        $this->comments->moderate($id, 'REJECTED');

        return Response::redirect('/admin/comments');
    }

    #[Post('/admin/categories', name: 'admin.categories.store')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function storeCategory(Request $request): Response
    {
        $result = $this->categories->createCategory((string) $request->input('name', ''));
        if ($result['error'] !== null) {
            return Response::redirect('/admin/categories?error=' . rawurlencode($result['error']));
        }

        return Response::redirect('/admin/categories');
    }

    #[Post('/admin/categories/{id}/archive', name: 'admin.categories.archive')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function archiveCategory(Request $request, int $id): Response
    {
        $result = $this->categories->archiveCategory($id);
        if ($result['error'] !== null) {
            return Response::redirect('/admin/categories?error=' . rawurlencode($result['error']));
        }

        return Response::redirect('/admin/categories');
    }

    #[Post('/admin/categories/{id}/unarchive', name: 'admin.categories.unarchive')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function unarchiveCategory(Request $request, int $id): Response
    {
        $result = $this->categories->unarchiveCategory($id);
        if ($result['error'] !== null) {
            return Response::redirect('/admin/categories?error=' . rawurlencode($result['error']));
        }

        return Response::redirect('/admin/categories');
    }

    #[Post('/admin/posts/{id}/trash', name: 'admin.posts.trash')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function trashPost(Request $request, int $id): Response
    {
        $this->posts->trashPost($id);

        return Response::redirect('/admin/posts');
    }

    #[Post('/admin/posts/{id}/restore', name: 'admin.posts.restore')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function restorePost(Request $request, int $id): Response
    {
        $this->posts->restorePost($id);

        return Response::redirect('/admin/posts?view=trash');
    }

    #[Post('/admin/posts/{id}/audio/regenerate', name: 'admin.posts.audio.regenerate')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function regeneratePostAudio(Request $request, int $id): Response
    {
        $this->audio->regenerate($id);
        return Response::redirect('/admin/posts/' . $id . '/edit');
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

    #[Post('/admin/posts/autosave', name: 'admin.posts.autosave')]
    #[Middleware(AdminAuthMiddleware::class)]
    public function autosavePost(Request $request): Response
    {
        $input = $request->input();
        $id = isset($input['id']) && is_numeric($input['id']) ? (int) $input['id'] : null;
        $this->categories->activeCategories();
        $result = $this->posts->autosavePost($id, $this->postInput($input));

        return Response::json(
            $result['errors'] === []
                ? ['postId' => $result['postId'], 'saved' => true]
                : ['errors' => $result['errors']],
            $result['errors'] === [] ? 200 : 422,
        );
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
            'categories' => $this->categories->activeCategories(),
        ]);
    }

    private function savePost(Request $request, ?int $id): Response
    {
        $input = $request->input();
        $this->categories->activeCategories();
        $values = $this->postInput($input);
        $result = $this->posts->savePost($id, $values);

        if ($result['errors'] !== []) {
            return $this->renderPostEditor($request, $id === null ? null : $this->posts->postForEditor($id), $result['errors'], $values)
                ->withStatus(422);
        }

        if ($result['post']['status'] === 'PUBLISHED' && $result['post']['id'] !== null) {
            $this->audio->ensureQueued((int) $result['post']['id']);
        }
        return Response::redirect('/admin/posts/' . $result['post']['id'] . '/edit');
    }

    /**
     * @param array<string, mixed> $input
     * @return array{title: string, slug: string, summary: string, content: string, category: string, status: string, scheduleAt: string, scheduleTimezone: string}
     */
    private function postInput(array $input): array
    {
        return [
            'title' => (string) ($input['title'] ?? ''),
            'slug' => (string) ($input['slug'] ?? ''),
            'summary' => (string) ($input['summary'] ?? ''),
            'content' => (string) ($input['content'] ?? ''),
            'category' => (string) ($input['category'] ?? ''),
            'status' => (string) ($input['status'] ?? 'DRAFT'),
            'scheduleAt' => (string) ($input['scheduleAt'] ?? ''),
            'scheduleTimezone' => (string) ($input['scheduleTimezone'] ?? ''),
            'categories' => is_array($input['categories'] ?? null)
                ? array_values(array_filter($input['categories'], 'is_string'))
                : (isset($input['category']) && is_string($input['category']) && $input['category'] !== ''
                    ? [$input['category']]
                    : []),
        ];
    }
}
