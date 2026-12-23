<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use Marko\Database\Entity\Entity;
use Marko\Database\Entity\EntityCollection;

interface CommentRepositoryInterface
{
    public function find(int|string $id): ?Entity;

    public function findAll(): EntityCollection;

    public function save(Entity $entity): void;
}
