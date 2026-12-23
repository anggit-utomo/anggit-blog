<?php

declare(strict_types=1);

namespace App\Blog\Service;

interface CommentManagementServiceInterface
{
    /**
     * @return list<array{id: int|null, postId: int, postTitle: string, postSlug: string, nickname: string, content: string, status: string, createdAt: string}>
     */
    public function forPost(int $postId, string $status = 'APPROVED'): array;

    /**
     * @return list<array{id: int|null, postId: int, postTitle: string, postSlug: string, nickname: string, content: string, status: string, createdAt: string}>
     */
    public function allComments(?string $status = null): array;

    /**
     * @return array{success: bool, error: string|null}
     */
    public function submit(int $postId, string $nickname, string $content, string $honeypot = ''): array;

    public function moderate(int $id, string $status): bool;
}
