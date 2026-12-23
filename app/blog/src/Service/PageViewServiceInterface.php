<?php

declare(strict_types=1);

namespace App\Blog\Service;

interface PageViewServiceInterface
{
    public function record(int $postId): void;

    /** @return array{range:string,total:int,previousTotal:int,topPosts:list<array{title:string,slug:string,views:int}>,daily:list<array{date:string,views:int}>} */
    public function summary(int $days = 30): array;
}
