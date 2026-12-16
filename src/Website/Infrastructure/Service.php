<?php

declare(strict_types=1);

namespace App\Website\Infrastructure;

/**
 * The services we sell, each one with its own localized page.
 *
 * The case order is the display order on the home page and on the services index.
 */
enum Service: string
{
    case Audit = 'audit';
    case Upgrade = 'upgrade';
    case Development = 'development';
    case Coaching = 'coaching';
    case Cto = 'cto';
    case Training = 'training';

    public function routeName(): string
    {
        return 'app_service_' . $this->value;
    }

    /**
     * Slugs are written for the search queries each page targets, hence translated.
     *
     * @return array{en: string, fr: string}
     */
    public function paths(): array
    {
        return match ($this) {
            self::Audit => [
                'en' => '/symfony-audit',
                'fr' => '/fr/audit-symfony',
            ],
            self::Upgrade => [
                'en' => '/symfony-upgrade',
                'fr' => '/fr/migration-symfony',
            ],
            self::Development => [
                'en' => '/symfony-development',
                'fr' => '/fr/developpement-symfony',
            ],
            self::Coaching => [
                'en' => '/symfony-consulting',
                'fr' => '/fr/expert-symfony',
            ],
            self::Cto => [
                'en' => '/fractional-cto',
                'fr' => '/fr/cto-temps-partage',
            ],
            self::Training => [
                'en' => '/symfony-training',
                'fr' => '/fr/formation-symfony',
            ],
        };
    }

    public function tag(): string
    {
        return match ($this) {
            self::Audit => 'AUDIT',
            self::Upgrade => 'UPGRADE',
            self::Development => 'IMPL',
            self::Coaching => 'COACH',
            self::Cto => 'LEAD',
            self::Training => 'TRAIN',
        };
    }

    /**
     * @return 'expertise'|'implementation'|'upskill'
     */
    public function kind(): string
    {
        return match ($this) {
            self::Audit, self::Coaching, self::Cto => 'expertise',
            self::Upgrade, self::Development => 'implementation',
            self::Training => 'upskill',
        };
    }
}
