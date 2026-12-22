<?php

declare(strict_types=1);

use App\Blog\Service\PostReadTimeEstimator;

it('estimates one minute for short markdown content', function (): void {
    expect(PostReadTimeEstimator::estimate('## A short note' . "\n\n" . 'Three words here.'))
        ->toBe(1);
});

it('rounds reading time up to the next minute', function (): void {
    $markdown = implode(' ', array_fill(0, 201, 'word'));

    expect(PostReadTimeEstimator::estimate($markdown))->toBe(2);
});

it('does not count markdown syntax as words', function (): void {
    $markdown = "# Heading\n\n**bold** _italic_ [link](https://example.com) `code`";

    expect(PostReadTimeEstimator::estimate($markdown))->toBe(1);
});
