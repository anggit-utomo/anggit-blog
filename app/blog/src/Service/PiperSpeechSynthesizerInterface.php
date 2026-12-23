<?php

declare(strict_types=1);

namespace App\Blog\Service;

interface PiperSpeechSynthesizerInterface
{
    public function synthesize(string $text): string;
}
