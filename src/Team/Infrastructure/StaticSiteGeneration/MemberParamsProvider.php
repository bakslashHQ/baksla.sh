<?php

declare(strict_types=1);

namespace App\Team\Infrastructure\StaticSiteGeneration;

use App\Team\Domain\Repository\MemberRepository;
use Bakslash\StaticSiteBundle\ParamsProvider\ParamsProviderInterface;

final readonly class MemberParamsProvider implements ParamsProviderInterface
{
    public function __construct(
        private MemberRepository $memberRepository,
    ) {
    }

    public function provideParameterSets(): iterable
    {
        foreach ($this->memberRepository->findAll() as $member) {
            yield [
                'id' => $member->id->value,
            ];
        }
    }
}
