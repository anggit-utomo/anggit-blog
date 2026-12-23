<?php

declare(strict_types=1);

use App\Blog\Repository\CommentRepository;
use App\Blog\Repository\CommentRepositoryInterface;
use App\Blog\Service\CommentManagementService;
use App\Blog\Service\CommentManagementServiceInterface;

return [
    'bindings' => [
        CommentRepositoryInterface::class => CommentRepository::class,
        CommentManagementServiceInterface::class => CommentManagementService::class,
    ],
];
