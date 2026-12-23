<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Entity\Comment;
use Marko\Database\Repository\Repository;

class CommentRepository extends Repository implements CommentRepositoryInterface
{
    protected const string ENTITY_CLASS = Comment::class;
}
