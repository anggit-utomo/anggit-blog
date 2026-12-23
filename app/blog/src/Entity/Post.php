<?php

declare(strict_types=1);

namespace App\Blog\Entity;

use DateTimeImmutable;
use Marko\Database\Attributes\Column;
use Marko\Database\Attributes\Table;
use Marko\Database\Entity\Entity;

#[Table("posts")]
class Post extends Entity
{
    #[Column(primaryKey: true, autoIncrement: true)]
    public ?int $id = null;

    #[Column]
    public string $title;

    #[Column(unique: true)]
    public string $slug;

    #[Column(type: "TEXT")]
    public string $content;

    #[Column]
    public string $category;

    #[Column(type: "TEXT")]
    public string $categoriesJson = '[]';

    #[Column(type: "TEXT")]
    public string $summary;

    #[Column]
    public int $readTimeMinutes;

    #[Column]
    public ?DateTimeImmutable $publishedAt = null;

    #[Column]
    public ?DateTimeImmutable $updatedAt = null;

    #[Column]
    public ?DateTimeImmutable $deletedAt = null;

    #[Column(type: "TEXT")]
    public ?string $draftTitle = null;

    #[Column]
    public ?string $draftSlug = null;

    #[Column(type: "TEXT")]
    public ?string $draftSummary = null;

    #[Column(type: "TEXT")]
    public ?string $draftContent = null;

    #[Column(type: "TEXT")]
    public ?string $draftCategoriesJson = null;

    #[Column]
    public ?string $draftCategory = null;

    #[Column]
    public ?string $draftStatus = null;

    #[Column]
    public ?DateTimeImmutable $draftUpdatedAt = null;

    #[Column]
    public string $audioStatus = 'NOT_GENERATED';

    #[Column]
    public ?string $audioHash = null;
}
