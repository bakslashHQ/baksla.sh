<?php

declare(strict_types=1);

namespace App\Blog\Infrastructure\Rendering;

use App\Blog\Infrastructure\Rendering\CodeBlock\TempestCodeBlockRenderer;
use App\Blog\Infrastructure\Rendering\Emoji\GithubEmojiExtension;
use App\Blog\Infrastructure\Rendering\Heading\SectionHeadingRenderer;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block;
use League\CommonMark\Extension\DefaultAttributes\DefaultAttributesExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableRenderer;
use League\CommonMark\Renderer\HtmlDecorator;

final class LeagueMarkdownConverter
{
    private ?\League\CommonMark\MarkdownConverter $converter = null;

    public function __construct(
        private readonly TempestCodeBlockRenderer $codeBlockRenderer,
    ) {
    }

    public function convert(string $markdown): string
    {
        return (string) $this->getConverter()->convert($markdown);
    }

    private function getConverter(): \League\CommonMark\MarkdownConverter
    {
        if (!$this->converter instanceof \League\CommonMark\MarkdownConverter) {
            $environment = new Environment([
                'default_attributes' => [
                    Block\Heading::class => [
                        'class' => static fn (Block\Heading $node): array => match ($node->getLevel()) {
                            1 => throw new \InvalidArgumentException('Titles of level 1 are not accepted, please use the "title" metadata instead.'),
                            2,
                            3 => [],
                            default => throw new \InvalidArgumentException(sprintf('Heading level %d is not supported, please use level 2 or 3 only.', $node->getLevel())),
                        },
                    ],
                ],
            ]);

            $environment->addExtension(new CommonMarkCoreExtension());
            $environment->addExtension(new DefaultAttributesExtension());
            $environment->addExtension(new GithubFlavoredMarkdownExtension());
            $environment->addExtension(new GithubEmojiExtension());

            $environment->addRenderer(Block\FencedCode::class, $this->codeBlockRenderer);
            $environment->addRenderer(Block\Heading::class, new SectionHeadingRenderer());
            $environment->addRenderer(Table::class, new HtmlDecorator(new TableRenderer(), 'div', [
                'class' => 'table-scroll',
            ]));

            $this->converter = new \League\CommonMark\MarkdownConverter($environment);
        }

        return $this->converter;
    }
}
