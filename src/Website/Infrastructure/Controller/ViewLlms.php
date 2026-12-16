<?php

declare(strict_types=1);

namespace App\Website\Infrastructure\Controller;

use App\Blog\Domain\Repository\ArticleRepository;
use App\Team\Domain\Repository\MemberRepository;
use Bakslash\StaticSiteBundle\Attribute\Prerender;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

#[AsController]
final readonly class ViewLlms
{
    public function __construct(
        private ArticleRepository $articleRepository,
        private MemberRepository $memberRepository,
        private Environment $twig,
    ) {
    }

    #[Route(path: '/llms.txt', name: 'app_llms', methods: [Request::METHOD_GET], format: 'txt')]
    #[Prerender]
    public function __invoke(): Response
    {
        return new Response(
            $this->twig->render('pages/website/llms.txt.twig', [
                'articles' => $this->articleRepository->findAll(),
                'members' => $this->memberRepository->findAll(),
            ]),
            headers: [
                'Content-Type' => 'text/markdown; charset=utf-8',
            ],
        );
    }
}
