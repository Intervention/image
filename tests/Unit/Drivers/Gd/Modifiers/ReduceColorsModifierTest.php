<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Drivers\Gd\Modifiers;

use Intervention\Image\Exceptions\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Modifiers\ReduceColorsModifier;
use Intervention\Image\Tests\GdTestCase;

#[RequiresPhpExtension('gd')]
#[CoversClass(\Intervention\Image\Modifiers\ReduceColorsModifier::class)]
#[CoversClass(\Intervention\Image\Drivers\Gd\Modifiers\ReduceColorsModifier::class)]
final class ReduceColorsModifierTest extends GdTestCase
{
    public function testColorChange(): void
    {
        $image = $this->readTestImage('gradient.bmp');
        $this->assertColorCount(15, $image);
        $image->modify(new ReduceColorsModifier(4));
        $this->assertColorCount(4, $image);
    }

    public function testNoColorReduction(): void
    {
        $image = $this->readTestImage('gradient.bmp');
        $this->assertColorCount(15, $image);
        $image->modify(new ReduceColorsModifier(150));
        $this->assertColorCount(15, $image);
    }

    public function testInvalidColorInput(): void
    {
        $image = $this->readTestImage('gradient.bmp');
        $this->expectException(InvalidArgumentException::class);
        $image->modify(new ReduceColorsModifier(0));
    }

    private function assertColorCount(int $count, ImageInterface $image): void
    {
        $colors = [];
        $width = $image->width();
        $height = $image->height();
        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $rgb = imagecolorat($image->core()->native(), $x, $y);
                $color = imagecolorsforindex($image->core()->native(), $rgb);
                $color = implode('-', $color);
                $colors[$color] = $color;
            }
        }

        $this->assertEquals(count($colors), $count);
    }

    public function testVerifyColorValueAfterQuantization(): void
    {
        $image = $this->createTestImage(3, 2)->fill('f00');
        $image->modify(new ReduceColorsModifier(1));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(1, 1), 4);
    }

    public function testOpaqueBackgroundColorStaysOpaque(): void
    {
        // white is the default background color
        $image = $this->createTestImageTransparent(4, 4);
        $image->drawPixel(1, 1, 'fff');
        $image->drawPixel(2, 2, 'f00');
        $image->modify(new ReduceColorsModifier(16));
        $this->assertColor(255, 255, 255, 255, $image->colorAt(1, 1), 4);
        $this->assertColor(255, 0, 0, 255, $image->colorAt(2, 2), 4);
        $this->assertTransparency($image->colorAt(0, 0));

        $image = $this->createTestImageTransparent(4, 4);
        $image->drawPixel(1, 1, '000');
        $image->drawPixel(2, 2, 'f00');
        $image->modify(new ReduceColorsModifier(16, background: '000'));
        $this->assertColor(0, 0, 0, 255, $image->colorAt(1, 1), 4);
        $this->assertColor(255, 0, 0, 255, $image->colorAt(2, 2), 4);
        $this->assertTransparency($image->colorAt(0, 0));
    }

    public function testBlendSemiTransparentColorsAgainstBackground(): void
    {
        $image = $this->createTestImageTransparent(4, 4);
        $image->drawPixel(1, 1, 'rgba(255, 0, 0, .5)');
        $image->modify(new ReduceColorsModifier(16));
        $this->assertColor(255, 128, 128, 255, $image->colorAt(1, 1), 4);
        $this->assertTransparency($image->colorAt(0, 0));
    }
}
