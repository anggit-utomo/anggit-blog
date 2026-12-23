<?php

declare(strict_types=1);

namespace App\Blog\Entity;

use DateTimeImmutable;
use Marko\Database\Attributes\Column;
use Marko\Database\Attributes\Table;
use Marko\Database\Entity\Entity;

#[Table("comments", unmanagedIndexes: ["comments_post_id_status_index", "comments_status_created_at_index"])]
class Comment extends Entity
{
    #[Column(primaryKey: true, autoIncrement: true)]
    public ?int $id = null;

    #[Column(references: "posts.id", onDelete: "CASCADE")]
    public int $postId;

    #[Column]
    public string $nickname;

    #[Column(type: "TEXT")]
    public string $content;

    #[Column]
    public string $status = 'PENDING';

    #[Column]
    public DateTimeImmutable $createdAt;
}
