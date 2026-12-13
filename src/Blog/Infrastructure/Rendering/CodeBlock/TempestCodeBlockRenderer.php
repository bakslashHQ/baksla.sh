<?php

declare(strict_types=1);

namespace App\Blog\Infrastructure\Rendering\CodeBlock;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tempest\Highlight\Highlighter;
use Tempest\Highlight\Themes\CssTheme;

final class TempestCodeBlockRenderer implements NodeRendererInterface
{
    private ?Highlighter $highlighter = null;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        $this->highlighter ??= new Highlighter(new CssTheme());

        if (!$node instanceof FencedCode) {
            throw new \InvalidArgumentException(sprintf('Block must be instance of "%s".', FencedCode::class));
        }

        preg_match('/^(?<language>[\w]+)/', $node->getInfoWords()[0] ?? 'txt', $matches);
        $language = $matches['language'] ?? 'txt';

        $parsed = $this->highlighter->parse($node->getLiteral(), $language);
        $ariaLabel = $this->translator->trans('blog.article.code_sample', [
            'language' => $language,
        ]);

        return sprintf(
            '<pre data-lang="%s" tabindex="0" aria-label="%s" class="notranslate">%s</pre>',
            htmlspecialchars($language, ENT_QUOTES),
            htmlspecialchars($ariaLabel, ENT_QUOTES),
            $parsed,
        );
    }
}
