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
                'en' => '/services/symfony-audit',
                'fr' => '/fr/services/audit-symfony',
            ],
            self::Upgrade => [
                'en' => '/services/symfony-upgrade',
                'fr' => '/fr/services/migration-symfony',
            ],
            self::Development => [
                'en' => '/services/symfony-development',
                'fr' => '/fr/services/developpement-symfony',
            ],
            self::Coaching => [
                'en' => '/services/symfony-consulting',
                'fr' => '/fr/services/expert-symfony',
            ],
            self::Cto => [
                'en' => '/services/fractional-cto',
                'fr' => '/fr/services/cto-temps-partage',
            ],
            self::Training => [
                'en' => '/services/symfony-training',
                'fr' => '/fr/services/formation-symfony',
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
