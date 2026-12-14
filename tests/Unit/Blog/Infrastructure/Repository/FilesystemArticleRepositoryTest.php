<?php

declare(strict_types=1);

namespace App\Tests\Unit\Blog\Infrastructure\Repository;

use App\Blog\Domain\Exception\MissingArticleException;
use App\Blog\Domain\Factory\ArticleFactory;
use App\Blog\Domain\Factory\ArticleFactory\HtmlProvider;
use App\Blog\Domain\Model\Article;
use App\Blog\Infrastructure\Repository\FilesystemArticleRepository;
use App\Blog\Infrastructure\Repository\YamlMetadataProvider;
use App\Team\Domain\Model\MemberId;
use App\Team\Infrastructure\Repository\InMemoryMemberRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Translation\LocaleSwitcher;

final class FilesystemArticleRepositoryTest extends TestCase
{
    private Filesystem $fs;

    private string $articlesDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fs = new Filesystem();

        $this->articlesDir = \sprintf('%s/bakslash_test/articles', sys_get_temp_dir());

        if ($this->fs->exists($this->articlesDir)) {
            $this->fs->remove($this->articlesDir);
        }

        $this->fs->mkdir($this->articlesDir);
    }

    public function testGet(): void
    {
        $this->createArticleFile('1.en.md.twig');

        $article = $this->getRepository()->get('1');

        $this->assertInstanceOf(Article::class, $article);
        $this->assertSame('1', $article->id);
    }

    public function testGetThrowsIfNotFound(): void
    {
        $this->expectException(MissingArticleException::class);
        $this->expectExceptionMessageIs('"1" article does not exist.');

        $this->getRepository()->get('1');
    }

    public function testGetBySlug(): void
    {
        $this->createArticleFile('1.en.md.twig', slug: 'custom-slug');

        $article = $this->getRepository()->getBySlug('custom-slug');

        $this->assertInstanceOf(Article::class, $article);
        $this->assertSame('1', $article->id);
        $this->assertSame('custom-slug', $article->slug);
    }

    public function testGetBySlugThrowsIfNotFound(): void
    {
        $this->createArticleFile('1.en.md.twig');

        $this->expectException(MissingArticleException::class);

        $this->getRepository()->getBySlug('missing');
    }

    public function testFindLatestReturnsNullWhenThereAreNoArticles(): void
    {
        $latest = $this->getRepository()->findLatest();

        $this->assertNotInstanceOf(\App\Blog\Domain\Model\Article::class, $latest);
    }

    public function testFindLatestReturnsMostRecentlyPublishedArticle(): void
    {
        $this->createArticleFile('older.en.md.twig', '2024-01-01');
        $this->createArticleFile('middle.en.md.twig', '2025-06-15');
        $this->createArticleFile('newest.en.md.twig', '2026-05-01');

        $latest = $this->getRepository()->findLatest();

        $this->assertInstanceOf(Article::class, $latest);
        $this->assertSame('newest', $latest->id);
    }

    public function testFindAll(): void
    {
        $this->createArticleFile('1.en.md.twig');
        $this->createArticleFile('2.en.md.twig');
        $this->fs->touch(sprintf('%s/3.fr.md.twig', $this->articlesDir));
        $this->fs->touch(sprintf('%s/4.txt', $this->articlesDir));

        $articles = $this->getRepository()->findAll();

        $this->assertCount(2, $articles);
        $this->assertSame(['1', '2'], array_column($articles, 'id'));
    }

    public function testFindAllOrdersByPublishedAtDesc(): void
    {
        $this->createArticleFile('older.en.md.twig', '2024-01-01');
        $this->createArticleFile('newest.en.md.twig', '2026-05-01');
        $this->createArticleFile('middle.en.md.twig', '2025-06-15');

        $articles = $this->getRepository()->findAll();

        $this->assertSame(['newest', 'middle', 'older'], array_column($articles, 'id'));
    }

    public function testFindByAuthorReturnsTheArticlesOfThatAuthor(): void
    {
        $this->createArticleFile('1.en.md.twig');
        $this->createArticleFile('2.en.md.twig');

        $articles = $this->getRepository()->findByAuthor(MemberId::MathiasArlaud);

        $this->assertSame(['1', '2'], array_column($articles, 'id'));
    }

    public function testFindByAuthorReturnsNothingForAnotherMember(): void
    {
        $this->createArticleFile('1.en.md.twig');

        $articles = $this->getRepository()->findByAuthor(MemberId::RobinChalas);

        $this->assertSame([], $articles);
    }

    private function getRepository(): FilesystemArticleRepository
    {
        $htmlProvider = $this->createStub(HtmlProvider::class);
        $htmlProvider->method('provide')->willReturn('html');

        $articleFactory = new ArticleFactory(
            new InMemoryMemberRepository([aMember()->withId(MemberId::MathiasArlaud)->build()]),
            new YamlMetadataProvider($this->articlesDir),
            $htmlProvider,
        );

        return new FilesystemArticleRepository($articleFactory, new LocaleSwitcher('en', []), $this->articlesDir);
    }

    private function createArticleFile(string $filename, string $publishedAt = '2025-01-01', ?string $slug = null): void
    {
        $slug ??= explode('.', $filename)[0];

        $lines = [
            '---',
            'author: mathias-arlaud',
            'title: Title',
            'description: Description',
            sprintf('published_at: %s', $publishedAt),
            sprintf('slug: %s', $slug),
            '---',
        ];

        $this->fs->dumpFile(sprintf('%s/%s', $this->articlesDir, $filename), implode("\n", $lines));
    }
}
