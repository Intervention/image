<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Colors\Themes\Monochromatic;

use Intervention\Image\Color;
use Intervention\Image\Colors\Hsl\Colorspace as Hsl;
use Intervention\Image\Colors\Palette;
use Intervention\Image\Colors\Themes\Monochromatic\Definition;
use Intervention\Image\Colors\Themes\Monochromatic\Theme;
use Intervention\Image\Interfaces\DriverInterface;
use Intervention\Image\Interfaces\PaletteInterface;
use Intervention\Image\Tests\BaseTestCase;
use Intervention\Image\Tests\Providers\DriverProvider;
use Intervention\Image\Tests\Resource;
use PHPUnit\Framework\Attributes\DataProviderExternal;

class DefinitionTest extends BaseTestCase
{
    #[DataProviderExternal(DriverProvider::class, 'drivers')]
    public function testExtractColors(DriverInterface $driver): void
    {
        $definition = new Definition();
        $result = $definition->collectColors(Resource::create('apple.jpg')->imageObject($driver));
        $this->assertInstanceOf(PaletteInterface::class, $result);
        $this->assertGreaterThan(0, count($result));
        $this->assertLessThanOrEqual(8, count($result));
    }

    public function testThemeColors(): void
    {
        $base = Color::rgb(51, 128, 204);
        $palette = new Palette();
        $palette->addColor(Color::rgb(255, 255, 255), 50);
        $palette->addColor($base, 30);
        $palette->addColor(Color::rgb(120, 120, 120), 20);

        $definition = new Definition();
        $result = $definition->themeColors($palette);

        $this->assertInstanceOf(Theme::class, $result);
        $this->assertColor(51, 128, 204, 255, $result->base);
        $this->assertNotNull($result->dark);
        $this->assertNotNull($result->darker);
        $this->assertNotNull($result->light);
        $this->assertNotNull($result->lighter);
        $this->assertNotNull($result->accent);

        $baseHsl = $result->base->toColorspace(Hsl::class);
        $darkHsl = $result->dark->toColorspace(Hsl::class);
        $darkerHsl = $result->darker->toColorspace(Hsl::class);
        $lightHsl = $result->light->toColorspace(Hsl::class);
        $lighterHsl = $result->lighter->toColorspace(Hsl::class);
        $accentHsl = $result->accent->toColorspace(Hsl::class);

        $this->assertLessThan($darkHsl->luminance()->value(), $darkerHsl->luminance()->value());
        $this->assertLessThan($baseHsl->luminance()->value(), $darkHsl->luminance()->value());
        $this->assertGreaterThan($baseHsl->luminance()->value(), $lightHsl->luminance()->value());
        $this->assertGreaterThan($lightHsl->luminance()->value(), $lighterHsl->luminance()->value());
        $this->assertGreaterThan($baseHsl->saturation()->value(), $accentHsl->saturation()->value());
    }

    public function testThemeColorsGrayscaleFallback(): void
    {
        $palette = new Palette();
        $palette->addColor(Color::rgb(128, 128, 128), 10);
        $palette->addColor(Color::rgb(40, 40, 40), 5);

        $definition = new Definition();
        $result = $definition->themeColors($palette);

        $this->assertInstanceOf(Theme::class, $result);
        $this->assertColor(128, 128, 128, 255, $result->base);
        $this->assertTrue($result->accent->isGrayscale());
        $this->assertNotEquals($result->base->toHex(), $result->accent->toHex());
    }

    public function testThemeColorsHighSaturationAccentDiffersFromBase(): void
    {
        $palette = new Palette([Color::rgb(255, 0, 0)]);

        $definition = new Definition();
        $result = $definition->themeColors($palette);

        $this->assertInstanceOf(Theme::class, $result);
        $this->assertColor(255, 0, 0, 255, $result->base);
        $this->assertNotEquals($result->base->toHex(), $result->accent->toHex());
    }

    public function testThemeColorsEmptyPalette(): void
    {
        $definition = new Definition();
        $result = $definition->themeColors(new Palette());

        $this->assertInstanceOf(Theme::class, $result);
        $this->assertNull($result->base);
        $this->assertNull($result->dark);
        $this->assertNull($result->darker);
        $this->assertNull($result->light);
        $this->assertNull($result->lighter);
        $this->assertNull($result->accent);
        $this->assertCount(0, $result->toPalette());
    }

    public function testThemeIndependentOfPaletteOrder(): void
    {
        $paletteA = new Palette();
        $paletteA->addColor(Color::rgb(40, 120, 200), 10);
        $paletteA->addColor(Color::rgb(200, 120, 40), 10);

        $paletteB = new Palette();
        $paletteB->addColor(Color::rgb(200, 120, 40), 10);
        $paletteB->addColor(Color::rgb(40, 120, 200), 10);

        $definition = new Definition();
        $themeA = $definition->themeColors($paletteA);
        $themeB = $definition->themeColors($paletteB);

        $this->assertEquals($themeA->toPalette()->toArray(), $themeB->toPalette()->toArray());
    }
}
