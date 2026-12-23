<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Entity\Post;
use App\Blog\Job\GeneratePostAudioJob;
use App\Blog\Repository\PostRepository;
use DateTimeImmutable;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use Marko\Filesystem\Contracts\FilesystemManagerInterface;
use Marko\Queue\QueueInterface;
use RuntimeException;
use Throwable;

final readonly class PostAudioService implements PostAudioServiceInterface
{
    public function __construct(
        private PostRepository $posts,
        private QueueInterface $queue,
        private FilesystemManagerInterface $filesystems,
        private PiperSpeechSynthesizerInterface $synthesizer,
    ) {}

    public function ensureQueued(int $postId): string
    {
        $post = $this->publishedPost($postId);
        if (!$post instanceof Post) {
            return 'NOT_AVAILABLE';
        }
        $hash = $this->contentHash($post);
        $disk = $this->filesystems->disk('local');
        $path = $this->path($postId, $hash);
        if ($post->audioStatus === 'READY' && $post->audioHash === $hash && $disk->exists($path)) {
            return 'READY';
        }
        if ($post->audioStatus === 'PENDING' && $post->audioHash === $hash) {
            return 'PENDING';
        }
        if ($post->audioStatus === 'FAILED' && $post->audioHash === $hash) {
            return 'FAILED';
        }
        if ($post->audioHash !== null && $post->audioHash !== $hash) {
            $disk->delete($this->path($postId, $post->audioHash));
        }
        $post->audioStatus = 'PENDING';
        $post->audioHash = $hash;
        $this->posts->save($post);
        try {
            $this->queue->push(new GeneratePostAudioJob($postId, $hash), 'audio');
        } catch (Throwable $error) {
            $post->audioStatus = 'FAILED';
            $this->posts->save($post);
            throw $error;
        }

        return 'PENDING';
    }

    public function regenerate(int $postId): string
    {
        $post = $this->publishedPost($postId);
        if (!$post instanceof Post) {
            return 'NOT_AVAILABLE';
        }
        if ($post->audioHash !== null) {
            $this->filesystems->disk('local')->delete($this->path($postId, $post->audioHash));
        }
        $post->audioStatus = 'NOT_GENERATED';
        $post->audioHash = null;
        $this->posts->save($post);

        return $this->ensureQueued($postId);
    }

    public function generate(int $postId, string $contentHash): void
    {
        $post = $this->publishedPost($postId);
        if (!$post instanceof Post || !hash_equals($this->contentHash($post), $contentHash)) {
            return;
        }
        $disk = $this->filesystems->disk('local');
        $path = $this->path($postId, $contentHash);
        try {
            $audio = $this->synthesizer->synthesize($this->speechText($post));
            if (!$disk->write($path, $audio)) {
                throw new RuntimeException('Could not store generated article audio.');
            }
            $post = $this->publishedPost($postId);
            if (!$post instanceof Post || !hash_equals($this->contentHash($post), $contentHash)) {
                $disk->delete($path);
                return;
            }
            $post->audioStatus = 'READY';
            $post->audioHash = $contentHash;
            $this->posts->save($post);
        } catch (Throwable $error) {
            $post = $this->posts->find($postId);
            if ($post instanceof Post && hash_equals($this->contentHash($post), $contentHash)) {
                $post->audioStatus = 'FAILED';
                $post->audioHash = $contentHash;
                $this->posts->save($post);
            }
            throw $error;
        }
    }

    public function audioForPublishedPost(int $postId): ?string
    {
        $post = $this->publishedPost($postId);
        if (!$post instanceof Post || $post->audioStatus !== 'READY' || $post->audioHash === null) {
            return null;
        }
        if (!hash_equals($this->contentHash($post), $post->audioHash)) {
            return null;
        }
        $disk = $this->filesystems->disk('local');
        $path = $this->path($postId, $post->audioHash);
        return $disk->exists($path) ? $disk->read($path) : null;
    }

    private function publishedPost(int $postId): ?Post
    {
        $post = $this->posts->find($postId);
        if (
            !$post instanceof Post
            || $post->publishedAt === null
            || $post->publishedAt > new DateTimeImmutable()
            || $post->deletedAt !== null
        ) {
            return null;
        }
        return $post;
    }

    private function path(int $postId, string $hash): string
    {
        return "blog-audio/{$postId}-{$hash}.wav";
    }

    private function contentHash(Post $post): string
    {
        return hash('sha256', $post->title . "\0" . $post->summary . "\0" . $post->content);
    }

    private function speechText(Post $post): string
    {
        $environment = new Environment(['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $body = strip_tags((string) (new MarkdownConverter($environment))->convert($post->content));
        $text = trim($post->title . '. ' . $post->summary . '. ' . $body);

        return html_entity_decode(preg_replace('/\s+/', ' ', $text) ?? $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
