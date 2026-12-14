<?php

declare(strict_types=1);

namespace App\Tests\Unit\Team\Infrastructure\StaticSiteGeneration;

use App\Team\Domain\Model\MemberId;
use App\Team\Infrastructure\Repository\InMemoryMemberRepository;
use App\Team\Infrastructure\StaticSiteGeneration\MemberParamsProvider;
use PHPUnit\Framework\TestCase;

final class MemberParamsProviderTest extends TestCase
{
    public function testProvideParameterSets(): void
    {
        $provider = new MemberParamsProvider(new InMemoryMemberRepository([
            aMember()->withId(MemberId::RobinChalas)->build(),
            aMember()->withId(MemberId::MathiasArlaud)->build(),
        ]));

        $parameterSets = iterator_to_array($provider->provideParameterSets(), false);

        $this->assertSame([
            [
                'id' => 'robin-chalas',
            ],
            [
                'id' => 'mathias-arlaud',
            ],
        ], $parameterSets);
    }
}
