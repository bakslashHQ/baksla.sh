<?php

declare(strict_types=1);

namespace App\Team\Domain\Model;

enum MemberId: string
{
    case EnzoSantamaria = 'enzo-santamaria';
    case FelixEymonot = 'felix-eymonot';
    case FlorianMerle = 'florian-merle';
    case HugoAlliaume = 'hugo-alliaume';
    case JeremyRomey = 'jeremy-romey';
    case MathiasArlaud = 'mathias-arlaud';
    case RobinChalas = 'robin-chalas';
    case ValmontPehautPietri = 'valmont-pehaut-pietri';
    case YazidHassani = 'yazid-hassani';

    public function getBioTranslationKey(): string
    {
        return match ($this) {
            self::EnzoSantamaria => 'team.bio.enzo-santamaria',
            self::FelixEymonot => 'team.bio.felix-eymonot',
            self::FlorianMerle => 'team.bio.florian-merle',
            self::HugoAlliaume => 'team.bio.hugo-alliaume',
            self::JeremyRomey => 'team.bio.jeremy-romey',
            self::MathiasArlaud => 'team.bio.mathias-arlaud',
            self::RobinChalas => 'team.bio.robin-chalas',
            self::ValmontPehautPietri => 'team.bio.valmont-pehaut-pietri',
            self::YazidHassani => 'team.bio.yazid-hassani',
        };
    }
}
