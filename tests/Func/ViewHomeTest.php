<?php

declare(strict_types=1);

namespace App\Tests\Func;

use App\Home\Infrastructure\Rendering\Components\Values;
use App\Team\Domain\Repository\TalkRepository;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

final class ViewHomeTest extends FunctionalTestCase
{
    use InteractsWithTwigComponents;

    private string $statsFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->statsFile = (string) self::getContainer()->getParameter('app.open_source_stats_file');
        new Filesystem()->dumpFile($this->statsFile, (string) json_encode([
            'symfony' => [
                'reviews' => 2,
                'pullRequests' => 3,
                'bugFixes' => 1,
            ],
            'symfony-ux' => [
                'reviews' => 1,
                'pullRequests' => 1,
            ],
        ]));
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->statsFile);

        parent::tearDown();
    }

    #[TestWith(['/'])]
    #[TestWith(['/fr'])]
    public function testHeroWordsFollowTheHeadingOrder(string $path): void
    {
        $crawler = $this->get($path);

        $this->assertSame([
            'home.hero.words.lovers',
            'home.hero.words.maintainers',
            'home.hero.words.advocates',
            'home.hero.words.developers',
        ], json_decode($crawler->filter('[data-controller="hero"]')->attr('data-hero-words-value') ?? '', true));
    }

    #[TestWith(['/'])]
    #[TestWith(['/fr'])]
    public function testHeroShowsSymfonyCoreTeamMembersWithVerifiableLinks(string $path): void
    {
        $links = $this->hrefs($this->get($path)->filter('[data-test-maintainers] a'));

        $this->assertSame([
            'https://symfony.com/doc/current/contributing/core_team.html#active-core-members',
            'https://github.com/Kocal',
            'https://github.com/mtarld',
            'https://github.com/chalasr',
            $path === '/' ? '/team' : '/fr/equipe',
        ], $links);
    }

    public function testHeroShowsTheSymfonyCoreTeamOfEachMaintainer(): void
    {
        $roles = $this->get('/')->filter('[data-test-maintainer-role]')->each(static fn (Crawler $role): string => $role->text());

        $this->assertSame(['UX Core Team · @Kocal', 'Core Team · @mtarld', 'Core Team · @chalasr'], $roles);
    }

    public function testHeroShowsTheFaceOfEveryOtherTeammate(): void
    {
        $teammates = $this->get('/')->filter('[data-test-teammate]')->each(static fn (Crawler $face): string => (string) $face->attr('alt'));

        $this->assertSame([
            'Enzo Santamaria',
            'Félix Eymonot',
            'Florian Merle',
            'Jérémy Romey',
            'Valmont Pehaut Pietri',
            'Yazid Hassani',
        ], $teammates);
    }

    #[TestWith(['/'])]
    #[TestWith(['/fr'])]
    public function testEveryValueLinksToPublicProofsInANewTab(string $path): void
    {
        $anchors = $this->get($path)->filter('#values [data-test-proof] a');
        $links = $this->hrefs($anchors);

        $this->assertSame(array_fill(0, \count($links), '_blank'), $anchors->each(static fn (Crawler $link): string => (string) $link->attr('target')));
        $this->assertStringStartsWith('https://github.com/search?type=pullrequests&q=is%3Apr%20repo%3Asymfony%2Fsymfony%20', $links[0]);
        $this->assertStringContainsString('author%3Amtarld', $links[0]);
        $this->assertSame([
            'https://github.com/symfony/symfony/pull/52510',
            'https://github.com/symfony/symfony/pull/51718',
            'https://github.com/symfony/symfony/pull/39802',
            'https://github.com/symfony/ux/pull/1937',
            'https://github.com/symfony/ux/pull/616',
        ], \array_slice($links, 1, 5));
        $this->assertStringStartsWith('https://github.com/search?type=pullrequests&q=is%3Apr%20is%3Amerged%20label%3ABug%20repo%3Asymfony%2Fsymfony%20', $links[6]);

        $talks = \array_slice($links, 7);
        $this->assertCount(\count($this->getService(TalkRepository::class)->findAll()), $talks);
        foreach ($talks as $talk) {
            $this->assertStringStartsWith('https://www.youtube.com/watch?v=', $talk);
        }
    }

    public function testSymfonyProofsCountWhatTheirLinksSearch(): void
    {
        $values = $this->mountTwigComponent('Home:Values');
        $this->assertInstanceOf(Values::class, $values);

        $this->assertSame(3, $values->getSymfonyPullRequestsCount());
        $this->assertSame(1, $values->getSymfonyBugFixesCount());
    }

    public function testServicePanelsUseAnElementThatAllowsTheTabpanelRole(): void
    {
        $panels = $this->get('/')->filter('#services [role="tabpanel"]');

        $this->assertGreaterThan(0, $panels->count());
        $this->assertSame(array_fill(0, $panels->count(), 'div'), $panels->each(static fn (Crawler $panel): string => $panel->nodeName()));
    }

    public function testEveryCollapsedProofNamesItsAuthors(): void
    {
        $authors = $this->get('/')->filter('#values [data-test-proof-authors]')->each(static fn (Crawler $author): string => $author->text());

        $this->assertSame(['· Mathias, Robin, Hugo', '· Mathias, Robin, Félix, Florian, Jérémy'], $authors);
    }

    public function testEveryOpenSourceLineLinksToTheMatchingGitHubSearch(): void
    {
        $links = $this->hrefs($this->get('/')->filter('#oss li a'));

        $this->assertCount(2, $links);
        foreach ($links as $link) {
            $this->assertStringStartsWith('https://github.com/search?type=pullrequests&q=is%3Apr%20', $link);
            $this->assertStringContainsString('author%3Achalasr', $link);
        }
        $this->assertStringContainsString('repo%3Asymfony%2Fsymfony%20', $links[0]);
        $this->assertStringContainsString('repo%3Asymfony%2Fux%20', $links[1]);
    }

    #[TestWith(['/'])]
    #[TestWith(['/fr'])]
    public function testStructuredDataNamesTheBrandAndItsDomain(string $path): void
    {
        $crawler = $this->get($path);

        $this->assertSelectorExists('meta[property="og:site_name"][content="Bakslash"]');

        $byType = [];
        foreach ($crawler->filter('script[type="application/ld+json"]') as $script) {
            $schema = json_decode($script->textContent, true, flags: \JSON_THROW_ON_ERROR);
            $this->assertIsArray($schema);
            $this->assertIsString($schema['@type']);
            $byType[$schema['@type']] = $schema;
        }

        $this->assertSame('Bakslash', $byType['Organization']['name']);
        $this->assertSame('baksla.sh', $byType['Organization']['alternateName']);
        $this->assertSame('Bakslash', $byType['WebSite']['name']);
        $this->assertSame('baksla.sh', $byType['WebSite']['alternateName']);
        $this->assertSame($byType['Organization']['url'], $byType['WebSite']['url']);
        $this->assertSame([
            [
                '@type' => 'Person',
                'name' => 'Mathias Arlaud',
                'url' => $path === '/' ? 'https://localhost/team/mathias-arlaud' : 'https://localhost/fr/equipe/mathias-arlaud',
            ],
            [
                '@type' => 'Person',
                'name' => 'Robin Chalas',
                'url' => $path === '/' ? 'https://localhost/team/robin-chalas' : 'https://localhost/fr/equipe/robin-chalas',
            ],
        ], $byType['Organization']['founder']);
    }

    /**
     * @return list<string>
     */
    private function hrefs(Crawler $links): array
    {
        return $links->each(static fn (Crawler $link): string => (string) $link->attr('href'));
    }
}
