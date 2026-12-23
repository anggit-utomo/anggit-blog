<?php

declare(strict_types=1);

use App\Blog\Repository\CommentRepository;
use App\Blog\Repository\CommentRepositoryInterface;

return [
    'bindings' => [
        CommentRepositoryInterface::class => CommentRepository::class,
    ],
];
