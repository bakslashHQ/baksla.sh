<?php

declare(strict_types=1);

namespace App\Tests\Func;

use App\Blog\Domain\Model\Article;
use App\Blog\Domain\Repository\ArticleRepository;
use App\Team\Domain\Model\MemberId;
use App\Team\Domain\Model\Talk;
use App\Team\Domain\Repository\MemberRepository;
use App\Team\Domain\Repository\TalkRepository;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

final class ViewMemberTest extends FunctionalTestCase
{
    public function testEveryMemberHasAPageInEveryLocale(): void
    {
        foreach ($this->getService(MemberRepository::class)->findAll() as $member) {
            foreach (['/team/%s', '/fr/equipe/%s'] as $pattern) {
                $this->get(sprintf($pattern, $member->id->value));

                $this->assertResponseIsSuccessful();
                $this->assertSelectorTextSame('h1', $member->getFullname());
            }
        }
    }

    public function testUnknownMemberIsNotFound(): void
    {
        $this->get('/team/john-doe');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testTitleAndDescriptionNameTheMember(): void
    {
        $this->get('/team/robin-chalas');

        $this->assertPageTitleSame('team.member.seo.title');
        $this->assertSelectorExists('meta[name="description"][content="team.bio.robin-chalas"]');
        $this->assertSelectorExists('img[alt="team.modal.photo_alt"]');
    }

    #[TestWith(['/team/robin-chalas', 'https://localhost/team/robin-chalas', 'https://localhost/'])]
    #[TestWith(['/fr/equipe/robin-chalas', 'https://localhost/fr/equipe/robin-chalas', 'https://localhost/fr'])]
    public function testStructuredDataDescribesThePersonAndTheirEmployer(string $path, string $url, string $homeUrl): void
    {
        $crawler = $this->get($path);

        $schema = json_decode($crawler->filter('script[type="application/ld+json"]')->text(), true, flags: \JSON_THROW_ON_ERROR);

        $this->assertIsArray($schema);
        $this->assertSame('ProfilePage', $schema['@type']);
        $person = $schema['mainEntity'];
        $this->assertIsArray($person);
        $this->assertSame('Person', $person['@type']);
        $this->assertSame('Robin Chalas', $person['name']);
        $this->assertSame('chalasr', $person['alternateName']);
        $this->assertSame($url, $person['url']);
        $this->assertSame([
            '@type' => 'Organization',
            'name' => 'Bakslash',
            'alternateName' => 'baksla.sh',
            'url' => $homeUrl,
        ], $person['worksFor']);
        $this->assertSame([
            'https://github.com/chalasr',
            'https://connect.symfony.com/profile/chalas_r',
            'https://twitter.com/chalas_r',
            'https://bsky.app/profile/chalasr.bsky.social',
            'https://www.linkedin.com/in/robinchalas',
        ], $person['sameAs']);
    }

    public function testListsTheTalksOfTheMember(): void
    {
        $talks = $this->getService(TalkRepository::class)->findBySpeaker(MemberId::RobinChalas);

        $links = $this->get('/team/robin-chalas')->filter('[data-test-member-talk]')->each(static fn (Crawler $link): string => (string) $link->attr('href'));

        $this->assertNotSame([], $links);
        $this->assertSame(array_map(static fn (Talk $talk): string => $talk->getUrl(), $talks), $links);
    }

    public function testListsTheArticlesOfTheMember(): void
    {
        $articles = $this->getService(ArticleRepository::class)->findByAuthor(MemberId::MathiasArlaud);

        $links = $this->get('/team/mathias-arlaud')->filter('[data-test-member-article]')->each(static fn (Crawler $link): string => (string) $link->attr('href'));

        $this->assertNotSame([], $links);
        $this->assertSame(array_map(static fn (Article $article): string => sprintf('/blog/%s', $article->slug), $articles), $links);
    }

    public function testMemberWithoutArticleHasNoArticleSection(): void
    {
        $this->get('/team/robin-chalas');

        $this->assertSelectorNotExists('#member-articles');
    }

    public function testLinksBackToTheTeamInTheCurrentLocale(): void
    {
        $crawler = $this->get('/fr/equipe/robin-chalas');

        $href = $crawler->filter('[data-test-member] header a')->first()->attr('href');

        $this->assertSame('/fr/equipe', $href);
    }
}
