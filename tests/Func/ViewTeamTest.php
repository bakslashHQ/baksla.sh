<?php

declare(strict_types=1);

namespace App\Tests\Func;

use App\Team\Domain\Model\Member;
use App\Team\Domain\Repository\MemberRepository;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

final class ViewTeamTest extends FunctionalTestCase
{
    public function testRenderProperHtml(): void
    {
        $this->get('/team');

        $this->assertSelectorTextContains('h1', 'team.title');
        $this->assertSelectorExists('[data-test-review]');
    }

    public function testMemberPhotoAltIsTranslated(): void
    {
        $this->get('/fr/equipe');

        $this->assertSelectorExists('img[alt="team.modal.photo_alt"]');
        $this->assertSelectorNotExists('img[alt^="Photo of"]');
    }

    public function testEveryTeamMemberHasHisModal(): void
    {
        $this->get('/team');

        foreach ($this->getService(MemberRepository::class)->findAll() as $member) {
            $this->assertSelectorExists(sprintf('[data-member-modal-member-value="%s"]', $member->id->value));
        }
    }

    #[TestWith(['/team', '/team/%s'])]
    #[TestWith(['/fr/equipe', '/fr/equipe/%s'])]
    public function testEveryModalLinksToTheMemberPage(string $path, string $pattern): void
    {
        $members = $this->getService(MemberRepository::class)->findAll();

        $links = $this->get($path)->filter('[data-test-member-profile-link]')->each(static fn (Crawler $a): string => (string) $a->attr('href'));

        $this->assertSame(array_values(array_map(static fn (Member $member): string => sprintf($pattern, $member->id->value), $members)), $links);
    }

    public function testEveryTeamMemberIsListedAsReviewer(): void
    {
        $crawler = $this->get('/team');
        $reviewers = $crawler->filter('[data-test-reviewers] [data-test-member-full-name]')->each(static fn (Crawler $a): string => $a->text());

        foreach ($this->getService(MemberRepository::class)->findAll() as $member) {
            $this->assertContains($member->getFullname(), $reviewers);
        }
    }

    public function testEveryTeamMemberComments(): void
    {
        $crawler = $this->get('/team');
        $commenters = $crawler->filter('[data-test-review-comment] [data-test-review-comment-reviewer]')->each(static fn (Crawler $a): string => $a->text());

        foreach ($this->getService(MemberRepository::class)->findAll() as $member) {
            $this->assertContains($member->getFullname(), $commenters);
        }
    }

}
