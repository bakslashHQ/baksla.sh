<?php

declare(strict_types=1);

namespace App\Website\Infrastructure\Controller;

use App\Website\Infrastructure\Service;
use Symfony\Component\HttpFoundation\Response;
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
    ) {
    }

    public function __invoke(Service $service): Response
    {
        return new Response($this->twig->render(sprintf('pages/services/%s.html.twig', $service->value), [
            'service' => $service,
        ]));
    }
}
