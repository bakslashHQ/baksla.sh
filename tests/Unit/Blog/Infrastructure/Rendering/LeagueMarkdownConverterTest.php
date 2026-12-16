<?php

declare(strict_types=1);

namespace App\Tests\Unit\Blog\Infrastructure\League\CommonMark;

use App\Blog\Infrastructure\Rendering\CodeBlock\TempestCodeBlockRenderer;
use App\Blog\Infrastructure\Rendering\LeagueMarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;

final class LeagueMarkdownConverterTest extends TestCase
{
    #[DataProvider('structuralDataProvider')]
    public function testStructure(string $expectedRegex, string $markdown): void
    {
        $this->assertMatchesRegularExpression($expectedRegex, $this->convert($markdown));
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function structuralDataProvider(): iterable
    {
        yield 'h2 has no class' => ['#<h2><span>title</span></h2>#', '## title'];
        yield 'h3 has no class' => ['#<h3>title</h3>#', '### title'];
        yield 'paragraph has no class' => ['#<p>foo</p>#', 'foo'];
        yield 'list has no class' => ['#<ul>\n<li>foo</li>#', '- foo'];
        yield 'h2 then h3 keeps both' => ["#<h2><span>title</span></h2>\n<h3>subtitle</h3>#", "## title\n### subtitle"];
        yield 'h2 keeps inline code in the same grid cell as its text' => ['#<h2><span>about <code[^>]*>css\(\)</code></span></h2>#', '## about `css()`'];
        yield 'emphasis stays plain' => ['#<em>foo</em>#', '_foo_'];
        yield 'link keeps href' => ['#href="https://example\.com"#', '[foo](https://example.com)'];
        yield 'code block exposes language' => ['#<pre data-lang="php"#', "```php\necho 'hi';\n```"];
        yield 'code block is not translated' => ['#<pre[^>]*\bclass="notranslate"#', "```php\necho 'hi';\n```"];
        yield 'code block is keyboard focusable' => ['#<pre[^>]*\btabindex="0"#', "```php\necho 'hi';\n```"];
        yield 'code block has aria label' => ['#<pre[^>]*\baria-label="[^"]+"#', "```php\necho 'hi';\n```"];
        yield 'table wrapped for overflow' => ['#<div class="table-scroll"><table>#', "| a | b |\n|---|---|\n| 1 | 2 |"];
        yield 'github emoji' => ['#🚀#', ':rocket:'];
    }

    public function testLevelOneHeadingThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Titles of level 1 are not accepted, please use the "title" metadata instead.');

        $this->convert('# Level 1');
    }

    public function testLevelFourHeadingThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Heading level 4 is not supported, please use level 2 or 3 only.');

        $this->convert('#### Level 4');
    }

    private function convert(string $markdown): string
    {
        return new LeagueMarkdownConverter(new TempestCodeBlockRenderer(new IdentityTranslator()))->convert($markdown);
    }
}
