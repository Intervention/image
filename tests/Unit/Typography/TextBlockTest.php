<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Typography;

use Intervention\Image\Tests\BaseTestCase;
use Intervention\Image\Typography\TextBlock;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(TextBlock::class)]
final class TextBlockTest extends BaseTestCase
{
    protected TextBlock $block;

    protected function setUp(): void
    {
        $this->block = new TextBlock(<<<EOF
            foo
            FooBar
            bar
            EOF);
    }

    public function testMixedLineEndings(): void
    {
        $block = new TextBlock("foo\r\nbar\rbaz\n");

        $this->assertSame(4, $block->count());
        $this->assertSame('foo', (string) $block->line(0));
        $this->assertSame('bar', (string) $block->line(1));
        $this->assertSame('baz', (string) $block->line(2));
        $this->assertSame('', (string) $block->line(3));
    }

    public function testCount(): void
    {
        $this->assertEquals(3, $this->block->count());
    }

    public function testLines(): void
    {
        $this->assertCount(3, $this->block->lines());
    }

    public function testGetLine(): void
    {
        $this->assertEquals('foo', $this->block->line(0));
        $this->assertEquals('FooBar', $this->block->line(1));
        $this->assertEquals('bar', $this->block->line(2));
        $this->assertNull($this->block->line(20));
    }

    public function testLongestLineKeepsFirstMatchWithCustomKeys(): void
    {
        $block = new TextBlock("a\nééé\nabc");
        $first = $block->line(1);
        $block->setLines(['short' => $block->line(0), 'first' => $first, 'last' => $block->line(2)]);

        $this->assertSame($first, $block->longestLine());
        $this->assertSame(['short', 'first', 'last'], array_keys($block->lines()));
    }

    public function testLongestLine(): void
    {
        $result = $this->block->longestLine();
        $this->assertEquals('FooBar', (string) $result);
    }
}
