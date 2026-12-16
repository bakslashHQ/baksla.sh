<?php

declare(strict_types=1);

namespace App\Team\Infrastructure\Controller;

use App\Blog\Domain\Model\Article;
use App\Blog\Domain\Repository\ArticleRepository;
use App\Team\Domain\Model\Member;
use App\Team\Domain\Model\MemberId;
use App\Team\Domain\Model\Talk;
use App\Team\Domain\Repository\MemberRepository;
use App\Team\Domain\Repository\TalkRepository;
use App\Team\Infrastructure\StaticSiteGeneration\MemberParamsProvider;
use Bakslash\StaticSiteBundle\Attribute\Prerender;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ViewMember
{
    public function __construct(
        private MemberRepository $memberRepository,
        private TalkRepository $talkRepository,
        private ArticleRepository $articleRepository,
    ) {
    }

    /**
     * @return array{member: Member, talks: list<Talk>, articles: list<Article>}
     */
    #[Route(path: [
        'en' => '/team/{id<[a-z-]+>}',
        'fr' => '/fr/equipe/{id<[a-z-]+>}',
    ], name: 'app_team_member', methods: [Request::METHOD_GET])]
    #[Prerender(params: MemberParamsProvider::class)]
    #[Template('pages/team/member.html.twig')]
    public function __invoke(MemberId $id): array
    {
        return [
            'member' => $this->memberRepository->get($id),
            'talks' => $this->talkRepository->findBySpeaker($id),
            'articles' => $this->articleRepository->findByAuthor($id),
        ];
    }
}
