<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Entity\Category;
use Marko\Database\Repository\Repository;

class CategoryRepository extends Repository
{
    protected const string ENTITY_CLASS = Category::class;
}
