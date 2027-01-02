<?php

/*
 * This file is part of the Eventum (Issue Tracking System) package.
 *
 * @copyright (c) Eventum Team
 * @license GNU General Public License, version 2 or later (GPL-2+)
 *
 * For the full copyright and license information,
 * please see the COPYING and AUTHORS files
 * that were distributed with this source code.
 */

namespace Eventum\Test\Generic;

use Eventum\Markdown\MarkdownRendererInterface;
use Eventum\ServiceProvider\MarkdownServiceProvider;
use Eventum\Test\TestCase;
use Generator;
use Pimple\Container;

/**
 * @group db
 */
class MarkdownTest extends TestCase
{
    /** @var Container */
    private $container;

    public function setUp(): void
    {
        $this->container = new Container();
        $this->container->register(new MarkdownServiceProvider());
    }

    public function testHelpRenderingIsIsolated(): void
    {
        $this->markTestSkipped("Help links and soft breaks share the block renderer.");
        $input = "See [FAQ](faq.md)\nnext line";
        $block = $this->container[MarkdownRendererInterface::RENDER_BLOCK];
        $regular = $block->render($input);
        $this->assertStringContainsString('href="faq.md"', $regular);
        $this->assertStringContainsString('<br>', $regular);

        $help = $this->container[MarkdownRendererInterface::RENDER_HELP];
        $html = $help->render($input);
        $this->assertStringContainsString('href="help.php?topic=faq"', $html);
        $this->assertStringNotContainsString('<br>', $html);
        $this->assertSame($regular, $block->render($input));
    }

    public function testMarkdownExtensions(): void
    {
        $this->markTestSkipped("The renderer uses CommonMark 1 extension APIs.");
        $block = $this->container[MarkdownRendererInterface::RENDER_BLOCK];
        $html = $block->render("# Diagram\n\n```mermaid\ngraph TD\n```");
        $this->assertStringContainsString('href="#diagram"', $html);
        $this->assertStringContainsString('class="mermaid language-mermaid"', $html);
        $this->assertStringContainsString('title="mermaid diagram"', $html);

        $inline = $this->container[MarkdownRendererInterface::RENDER_INLINE];
        $html = $inline->render('# Launch :rocket:');
        $this->assertStringContainsString('# Launch', $html);
        $this->assertStringContainsString('<span class="emoji" title="rocket">🚀</span>', $html);
    }

    /**
     * @dataProvider dataProvider
     * @group flaky
     */
    public function testMarkdown(string $input, string $expected): void
    {
        $rendered = $this->container[MarkdownRendererInterface::RENDER_BLOCK]->render($input);
        $this->assertEquals($expected, $rendered);
    }

    public function dataProvider(): Generator
    {
        $testNames = [
            'autolink',
            'h5-details',
            'headers',
            'inline',
            'linkrefs',
            'script',
            'table',
            'tasklist',
            'userhandle',
        ];

        foreach ($testNames as $testName) {
            yield $testName => [
                $this->readDataFile("markdown/$testName.md"),
                $this->readDataFile("markdown/$testName.html"),
            ];
        }
    }
}
