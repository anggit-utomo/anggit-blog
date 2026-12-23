<?php

declare(strict_types=1);

namespace App\Blog\Job;

use App\Blog\Service\PostAudioServiceInterface;
use Marko\Queue\Job;

final class GeneratePostAudioJob extends Job
{
    public function __construct(
        public readonly int $postId,
        public readonly string $contentHash,
    ) {
        $this->timeout = 300;
        $this->maxAttempts = 3;
        $this->backoff = [30, 120];
    }

    public function handle(PostAudioServiceInterface $audio): void
    {
        $audio->generate($this->postId, $this->contentHash);
    }
}
