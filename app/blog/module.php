<?php

declare(strict_types=1);

use App\Blog\Repository\CommentRepository;
use App\Blog\Repository\CommentRepositoryInterface;
use App\Blog\Service\CommentManagementService;
use App\Blog\Service\CommentManagementServiceInterface;
use App\Blog\Service\PageViewService;
use App\Blog\Service\PageViewServiceInterface;
use App\Blog\Service\PostAudioService;
use App\Blog\Service\PostAudioServiceInterface;
use App\Blog\Service\PiperSpeechSynthesizer;
use App\Blog\Service\PiperSpeechSynthesizerInterface;

return [
    'bindings' => [
        CommentRepositoryInterface::class => CommentRepository::class,
        CommentManagementServiceInterface::class => CommentManagementService::class,
        PageViewServiceInterface::class => PageViewService::class,
        PostAudioServiceInterface::class => PostAudioService::class,
        PiperSpeechSynthesizerInterface::class => PiperSpeechSynthesizer::class,
    ],
];
