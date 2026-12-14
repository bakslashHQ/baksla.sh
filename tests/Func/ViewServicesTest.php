<?php

declare(strict_types=1);

namespace App\Tests\Func;

use App\Blog\Infrastructure\Routing\ArticleUrlGenerator;
use App\Website\Infrastructure\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\LocaleSwitcher;

final class ViewServicesTest extends FunctionalTestCase
{
    #[TestWith(['/', 'en'])]
    #[TestWith(['/fr', 'fr'])]
    public function testIndexLinksEveryServiceInOrder(string $home, string $locale): void
    {
        $crawler = $this->get(rtrim($home, '/') . '/services');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'services.index.title');
        $this->assertSame(
            array_map(static fn (Service $service): string => $service->paths()[$locale], Service::cases()),
            $crawler->filter('[data-test-services] a')->each(static fn (Crawler $link): string => (string) $link->attr('href')),
        );
    }

    #[TestWith(['/', '/services'])]
    #[TestWith(['/fr/blog', '/fr/services'])]
    public function testFooterAndCommandPaletteLinkTheIndex(string $path, string $index): void
    {
        $crawler = $this->get($path);

        $this->assertCount(1, $crawler->filter(sprintf('footer a[href="%s"]', $index)));
        $this->assertCount(1, $crawler->filter(sprintf('#cmd-palette-listbox a[href="%s"]', $index)));
    }

    #[DataProvider('provideServicePages')]
    public function testServicePageRendersItsContent(Service $service, string $locale): void
    {
        $crawler = $this->get($service->paths()[$locale]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', sprintf('services.%s.title', $service->value));
        $this->assertPageTitleSame(sprintf('services.%s.seo.title', $service->value));
        $this->assertGreaterThanOrEqual(3, $crawler->filter('[data-test-service-body] h2')->count(), 'The content must be split into sections.');
        $this->assertSame(
            'mailto:hello@baksla.sh?subject=' . rawurlencode(sprintf('services.%s.title', $service->value)),
            $crawler->filter('[data-test-contact]')->attr('href'),
        );
    }

    #[TestWith(['en', '/blog/fixing-symfony-ux-security-vulnerabilities'])]
    #[TestWith(['fr', '/fr/blog/corriger-les-vulnerabilites-de-securite-symfony-ux'])]
    public function testArticlePathFollowsTheCurrentLocale(string $locale, string $expected): void
    {
        $path = $this->getService(LocaleSwitcher::class)->runWithLocale(
            $locale,
            fn (): string => $this->getService(ArticleUrlGenerator::class)->path('fixing-symfony-ux-security-vulnerabilities'),
        );

        $this->assertSame($expected, $path);
    }

    #[DataProvider('provideServicePages')]
    public function testServicePageLinksItsTranslations(Service $service, string $locale): void
    {
        $crawler = $this->get($service->paths()[$locale]);

        foreach ($service->paths() as $alternateLocale => $path) {
            $this->assertSame('https://localhost' . $path, $crawler->filter(sprintf('link[rel="alternate"][hreflang="%s"]', $alternateLocale))->attr('href'));
        }
        $this->assertSame('https://localhost' . $service->paths()[$locale], $crawler->filter('link[rel="canonical"]')->attr('href'));
    }

    #[DataProvider('provideServicePages')]
    public function testServicePageDescribesTheServiceForSearchEngines(Service $service, string $locale): void
    {
        $crawler = $this->get($service->paths()[$locale]);

        $schema = json_decode($crawler->filter('script[type="application/ld+json"]')->text(), true, flags: \JSON_THROW_ON_ERROR);

        $this->assertIsArray($schema);
        $this->assertSame('Service', $schema['@type']);
        $this->assertSame('https://localhost' . $service->paths()[$locale], $schema['url']);
        $this->assertIsArray($schema['provider']);
        $this->assertSame('Bakslash', $schema['provider']['name']);
        $this->assertSame($locale === 'fr', isset($schema['areaServed']));
    }

    #[DataProvider('provideServicePages')]
    public function testServicePageLinksTheOtherServices(Service $service, string $locale): void
    {
        $crawler = $this->get($service->paths()[$locale]);

        $expected = array_values(array_map(
            static fn (Service $other): string => $other->paths()[$locale],
            array_filter(Service::cases(), static fn (Service $other): bool => $other !== $service),
        ));

        $this->assertSame($expected, $crawler->filter('[data-test-other-services] a')->each(static fn (Crawler $link): string => (string) $link->attr('href')));
    }

    /**
     * @return iterable<string, array{Service, string}>
     */
    public static function provideServicePages(): iterable
    {
        foreach (Service::cases() as $service) {
            foreach (['en', 'fr'] as $locale) {
                yield sprintf('%s (%s)', $service->value, $locale) => [$service, $locale];
            }
        }
    }
}
