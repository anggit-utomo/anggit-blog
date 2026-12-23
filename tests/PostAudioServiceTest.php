<?php

declare(strict_types=1);

use App\Blog\Entity\Post;
use App\Blog\Job\GeneratePostAudioJob;
use App\Blog\Repository\PostRepository;
use App\Blog\Service\PostAudioService;
use App\Blog\Service\PiperSpeechSynthesizerInterface;
use Marko\Filesystem\Contracts\FilesystemInterface;
use Marko\Filesystem\Contracts\FilesystemManagerInterface;
use Marko\Queue\PushResult;
use Marko\Queue\QueueInterface;
use DateTimeImmutable;

it('invalidates old audio and queues replacement audio for a published content version', function (): void {
    $post = new Post();
    $post->id = 17;
    $post->title = 'Article title';
    $post->slug = 'article-title';
    $post->content = 'Updated article body.';
    $post->category = 'PHP';
    $post->categoriesJson = '[]';
    $post->summary = 'Article summary.';
    $post->readTimeMinutes = 1;
    $post->publishedAt = new DateTimeImmutable('-1 day');
    $post->audioStatus = 'READY';
    $post->audioHash = hash('sha256', "Article title\0Article summary.\0Old article body.");
    $currentHash = hash('sha256', "Article title\0Article summary.\0Updated article body.");

    $posts = $this->createMock(PostRepository::class);
    $posts->expects($this->once())->method('find')->with(17)->willReturn($post);
    $posts->expects($this->once())->method('save')->with($post);

    $disk = $this->createMock(FilesystemInterface::class);
    $disk->expects($this->once())->method('delete')->with('blog-audio/17-' . $post->audioHash . '.wav')->willReturn(true);
    $manager = $this->createMock(FilesystemManagerInterface::class);
    $manager->expects($this->once())->method('disk')->with('local')->willReturn($disk);

    $queue = $this->createMock(QueueInterface::class);
    $queue->expects($this->once())->method('push')
        ->with($this->callback(fn (object $job): bool => $job instanceof GeneratePostAudioJob
            && $job->postId === 17
            && $job->contentHash === $currentHash), 'audio')
        ->willReturn(PushResult::pushed('job-1'));

    $service = new PostAudioService(
        $posts,
        $queue,
        $manager,
        $this->createMock(PiperSpeechSynthesizerInterface::class),
    );

    expect($service->ensureQueued(17))->toBe('PENDING')
        ->and($post->audioStatus)->toBe('PENDING')
        ->and($post->audioHash)->toBe($currentHash);
});

it('does not serve cached audio whose content hash no longer matches', function (): void {
    $post = new Post();
    $post->id = 18;
    $post->title = 'Article title';
    $post->slug = 'article-title';
    $post->content = 'Current article body.';
    $post->category = 'PHP';
    $post->categoriesJson = '[]';
    $post->summary = 'Article summary.';
    $post->readTimeMinutes = 1;
    $post->publishedAt = new DateTimeImmutable('-1 day');
    $post->audioStatus = 'READY';
    $post->audioHash = hash('sha256', "Article title\0Article summary.\0Old article body.");

    $posts = $this->createMock(PostRepository::class);
    $posts->expects($this->once())->method('find')->with(18)->willReturn($post);
    $manager = $this->createMock(FilesystemManagerInterface::class);
    $manager->expects($this->never())->method('disk');

    $service = new PostAudioService(
        $posts,
        $this->createMock(QueueInterface::class),
        $manager,
        $this->createMock(PiperSpeechSynthesizerInterface::class),
    );

    expect($service->audioForPublishedPost(18))->toBeNull();
});
