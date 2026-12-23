<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Comment;
use App\Blog\Entity\Post;
use App\Blog\Repository\CommentRepositoryInterface;
use App\Blog\Repository\PostRepository;
use DateTimeImmutable;

final readonly class CommentManagementService implements CommentManagementServiceInterface
{
    public function __construct(
        private CommentRepositoryInterface $comments,
        private PostRepository $posts,
    ) {}

    /**
     * @return list<array{id: int|null, postId: int, postTitle: string, postSlug: string, nickname: string, content: string, status: string, createdAt: string}>
     */
    public function forPost(int $postId, string $status = 'APPROVED'): array
    {
        return array_values(array_filter(
            $this->allComments(),
            static fn (array $comment): bool => $comment['postId'] === $postId && $comment['status'] === $status,
        ));
    }

    /**
     * @return list<array{id: int|null, postId: int, postTitle: string, postSlug: string, nickname: string, content: string, status: string, createdAt: string}>
     */
    public function allComments(?string $status = null): array
    {
        $items = [];
        foreach ($this->comments->findAll() as $comment) {
            if (!$comment instanceof Comment || ($status !== null && $comment->status !== $status)) {
                continue;
            }
            $post = $this->posts->find($comment->postId);
            if (!$post instanceof Post || $post->deletedAt !== null) {
                continue;
            }
            $items[] = [
                'id' => $comment->id,
                'postId' => $comment->postId,
                'postTitle' => $post->title,
                'postSlug' => $post->slug,
                'nickname' => $comment->nickname,
                'content' => $comment->content,
                'status' => $comment->status,
                'createdAt' => $comment->createdAt->format('Y-m-d H:i'),
            ];
        }
        usort($items, static fn (array $a, array $b): int => $b['createdAt'] <=> $a['createdAt']);

        return $items;
    }

    /**
     * @return array{success: bool, error: string|null}
     */
    public function submit(int $postId, string $nickname, string $content, string $honeypot = ''): array
    {
        if (trim($honeypot) !== '') {
            return ['success' => true, 'error' => null];
        }
        $nickname = trim($nickname);
        $content = trim($content);
        if (mb_strlen($nickname) < 2 || mb_strlen($nickname) > 50) {
            return ['success' => false, 'error' => 'Nickname must be between 2 and 50 characters.'];
        }
        if (mb_strlen($content) < 2 || mb_strlen($content) > 2000) {
            return ['success' => false, 'error' => 'Comment must be between 2 and 2000 characters.'];
        }

        $post = $this->posts->find($postId);
        if (
            !$post instanceof Post
            || $post->deletedAt !== null
            || $post->publishedAt === null
            || $post->publishedAt > new DateTimeImmutable()
        ) {
            return ['success' => false, 'error' => 'Comments are not available for this post.'];
        }

        $comment = new Comment();
        $comment->postId = $postId;
        $comment->nickname = $nickname;
        $comment->content = $content;
        $comment->status = 'PENDING';
        $comment->createdAt = new DateTimeImmutable();
        $this->comments->save($comment);

        return ['success' => true, 'error' => null];
    }

    public function moderate(int $id, string $status): bool
    {
        if (!in_array($status, ['APPROVED', 'REJECTED'], true)) {
            return false;
        }
        $comment = $this->comments->find($id);
        if (!$comment instanceof Comment) {
            return false;
        }
        $comment->status = $status;
        $this->comments->save($comment);

        return true;
    }
}
