<?php

declare(strict_types=1);

namespace App\Blog\Service;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;

final class PostReadTimeEstimator
{
    private const int WORDS_PER_MINUTE = 200;

    public static function estimate(string $markdown): int
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());

        $text = strip_tags((string) (new MarkdownConverter($environment))->convert($markdown));
        preg_match_all("/[\\p{L}\\p{N}]+(?:['’][\\p{L}\\p{N}]+)*/u", $text, $matches);

        return max(1, (int) ceil(count($matches[0]) / self::WORDS_PER_MINUTE));
    }
}
