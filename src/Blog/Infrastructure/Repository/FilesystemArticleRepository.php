<?php

declare(strict_types=1);

namespace App\Blog\Infrastructure\Repository;

use App\Blog\Domain\Exception\MissingArticleException;
use App\Blog\Domain\Factory\ArticleFactory;
use App\Blog\Domain\Model\Article;
use App\Blog\Domain\Repository\ArticleRepository;
use App\Blog\Infrastructure\ArticleSource;
use App\Team\Domain\Model\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Translation\LocaleSwitcher;

final readonly class FilesystemArticleRepository implements ArticleRepository
{
    public function __construct(
        private ArticleFactory $articleFactory,
        private LocaleSwitcher $localeSwitcher,
        #[Autowire(param: 'app.articles_dir')]
        private string $articlesDir,
    ) {
    }

    public function get(string $id): Article
    {
        try {
            return $this->articleFactory->create($id, $this->localeSwitcher->getLocale());
        } catch (\OutOfBoundsException) {
            throw new MissingArticleException($id);
        }
    }

    public function getBySlug(string $slug): Article
    {
        foreach ($this->findAll() as $article) {
            if ($article->slug === $slug) {
                return $article;
            }
        }

        throw new MissingArticleException($slug);
    }

    public function findLatest(): ?Article
    {
        return $this->findAll()[0] ?? null;
    }

    public function findAll(): array
    {
        $locale = $this->localeSwitcher->getLocale();

        $files = new Finder()
            ->files()
            ->in($this->articlesDir)
            ->name(ArticleSource::glob($locale))
            ->ignoreVCSIgnored(true)
            ->sortByName();

        $articles = [];
        foreach ($files as $file) {
            $articles[] = $this->articleFactory->create(ArticleSource::id($file->getFilename(), $locale), $locale);
        }

        usort($articles, static fn (Article $a, Article $b): int => $b->publishedAt <=> $a->publishedAt);

        return $articles;
    }

    public function findByAuthor(MemberId $author): array
    {
        return array_values(array_filter($this->findAll(), static fn (Article $article): bool => $article->author->id === $author));
    }
}
