<?php

declare(strict_types=1);

namespace App\Tests\Unit\Team\Domain\Model;

use App\Team\Domain\Model\MemberId;
use PHPUnit\Framework\TestCase;

final class MemberIdTest extends TestCase
{
    public function testEveryMemberHasItsOwnBioTranslationKey(): void
    {
        $ids = MemberId::cases();

        $keys = array_map(static fn (MemberId $id): string => $id->getBioTranslationKey(), $ids);

        $this->assertSame(array_map(static fn (MemberId $id): string => \sprintf('team.bio.%s', $id->value), $ids), $keys);
    }
}
