<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Colors\Themes\Monochromatic;

use Intervention\Image\Color;
use Intervention\Image\Colors\Themes\Monochromatic\Theme;
use Intervention\Image\Interfaces\PaletteInterface;
use Intervention\Image\Tests\BaseTestCase;

class ThemeTest extends BaseTestCase
{
    public function testToPalette(): void
    {
        $palette = (new Theme(
            base: Color::rgb(1, 0, 0),
            dark: Color::rgb(2, 0, 0),
            darker: Color::rgb(3, 0, 0),
            light: Color::rgb(4, 0, 0),
            lighter: Color::rgb(5, 0, 0),
            accent: Color::rgb(6, 0, 0),
        ))->toPalette();

        $this->assertInstanceOf(PaletteInterface::class, $palette);
        $this->assertCount(6, $palette);
        $this->assertColor(1, 0, 0, 255, $palette[0]);
        $this->assertColor(2, 0, 0, 255, $palette[1]);
        $this->assertColor(3, 0, 0, 255, $palette[2]);
        $this->assertColor(4, 0, 0, 255, $palette[3]);
        $this->assertColor(5, 0, 0, 255, $palette[4]);
        $this->assertColor(6, 0, 0, 255, $palette[5]);
    }
}
