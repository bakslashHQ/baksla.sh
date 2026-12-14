<?php

declare(strict_types=1);

namespace App\Blog\Domain\Repository;

use App\Blog\Domain\Model\Article;
use App\Team\Domain\Model\MemberId;

interface ArticleRepository
{
    public function get(string $id): Article;

    public function getBySlug(string $slug): Article;

    public function findLatest(): ?Article;

    /**
     * @return list<Article>
     */
    public function findAll(): array;

    /**
     * @return list<Article>
     */
    public function findByAuthor(MemberId $author): array;
}
