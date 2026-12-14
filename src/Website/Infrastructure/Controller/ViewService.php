<?php

declare(strict_types=1);

namespace App\Website\Infrastructure\Controller;

use App\Blog\Infrastructure\Rendering\LeagueMarkdownConverter;
use App\Website\Infrastructure\Service;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Twig\Environment;

/**
 * Routes are declared in config/routes.php, one per {@see Service} case.
 */
#[AsController]
final readonly class ViewService
{
    public function __construct(
        private Environment $twig,
        private LeagueMarkdownConverter $markdownConverter,
    ) {
    }

    /**
     * @return array{service: Service, html: string}
     */
    #[Template('pages/services/show.html.twig')]
    public function __invoke(Service $service, Request $request): array
    {
        $markdown = $this->twig->render(sprintf('services/%s.%s.md.twig', $service->value, $request->getLocale()));

        return [
            'service' => $service,
            'html' => $this->markdownConverter->convert($markdown),
        ];
    }
}
