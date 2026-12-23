<?php

declare(strict_types=1);

namespace App\Blog\Service;

interface PostAudioServiceInterface
{
    public function ensureQueued(int $postId): string;

    public function regenerate(int $postId): string;

    public function generate(int $postId, string $contentHash): void;

    public function audioForPublishedPost(int $postId): ?string;
}
