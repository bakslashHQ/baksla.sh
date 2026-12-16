<?php

declare(strict_types=1);

namespace App\Team\Domain\Model;

/**
 * A talk given by members of the team, with a public recording or, failing that, a public page about it.
 */
final readonly class Talk
{
    /**
     * @param non-empty-string         $title
     * @param non-empty-string         $event       where and when it was given, e.g. "Forum PHP 2025"
     * @param \DateTimeImmutable       $publishedAt sorts the talks, the most recent first: the day the recording went online, or the day of the talk
     * @param non-empty-string|null    $youtubeId   null when no recording is public
     * @param non-empty-list<MemberId> $speakers
     * @param non-empty-string|null    $pageUrl     required when there is no recording
     */
    public function __construct(
        public string $title,
        public string $event,
        public \DateTimeImmutable $publishedAt,
        public ?string $youtubeId,
        public array $speakers,
        public ?string $pageUrl = null,
    ) {
        if ($youtubeId === null && $pageUrl === null) {
            throw new \InvalidArgumentException(\sprintf('The talk "%s" needs a YouTube video or a page URL.', $title));
        }
    }

    public function getUrl(): string
    {
        if ($this->youtubeId !== null) {
            return \sprintf('https://www.youtube.com/watch?v=%s', $this->youtubeId);
        }

        \assert($this->pageUrl !== null);

        return $this->pageUrl;
    }
}
