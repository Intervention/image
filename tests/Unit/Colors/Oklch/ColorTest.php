<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Colors\Oklch;

use Intervention\Image\Colors\Oklch\Channels\Alpha;
use Intervention\Image\Colors\Oklch\Channels\Hue;
use Intervention\Image\Colors\Oklch\Channels\Chroma;
use PHPUnit\Framework\Attributes\CoversClass;
use Intervention\Image\Colors\Oklch\Colorspace as OklchColorspace;
use Intervention\Image\Colors\Oklch\Channels\Lightness;
use Intervention\Image\Colors\Oklch\Color;
use Intervention\Image\Colors\Rgb\Color as RgbColor;
use Intervention\Image\Colors\Rgb\Colorspace as Rgb;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Interfaces\ColorChannelInterface;
use Intervention\Image\Tests\BaseTestCase;
use Intervention\Image\Tests\Providers\ColorDataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;

#[CoversClass(Color::class)]
final class ColorTest extends BaseTestCase
{
    public function testConstructor(): void
    {
        $color = new Color(0, 0, 0);
        $this->assertInstanceOf(Color::class, $color);
    }

    public function testCreate(): void
    {
        $color = Color::create(0, 0.123, 180);
        $this->assertInstanceOf(Color::class, $color);
        $this->assertEquals(
            [0.0, .123, 180, 255],
            array_map(
                fn(ColorChannelInterface $channel): int|float => $channel->value(),
                $color->channels(),
            ),
        );

        $color = Color::create(.51, -0.1, 2);
        $this->assertInstanceOf(Color::class, $color);
        $this->assertEquals(
            [.51, -0.1, 2, 255],
            array_map(
                fn(ColorChannelInterface $channel): int|float => $channel->value(),
                $color->channels(),
            ),
        );

        $color = Color::create(.51, -0.1, 2, .2);
        $this->assertInstanceOf(Color::class, $color);
        $this->assertEquals(
            [.51, -0.1, 2, 51],
            array_map(
                fn(ColorChannelInterface $channel): int|float => $channel->value(),
                $color->channels(),
            ),
        );
    }

    /**
     * @param $input array<string>
     * @param $channels array<string>
     */
    #[DataProviderExternal(ColorDataProvider::class, 'oklchString')]
    public function testParse(array $input, array $channels): void
    {
        $this->assertEquals(
            $channels,
            array_map(fn(ColorChannelInterface $channel): int|float =>
            $channel->value(), Color::parse(...$input)->channels()),
        );
    }

    public function testColorspace(): void
    {
        $color = new Color(0, 0, 0);
        $this->assertInstanceOf(OklchColorspace::class, $color->colorspace());
    }

    public function testChannels(): void
    {
        $color = new Color(0, 0, 0);
        $this->assertIsArray($color->channels());
        $this->assertCount(4, $color->channels());
    }

    public function testChannel(): void
    {
        $color = new Color(0, .1, 2);

        $channel = $color->channel(Lightness::class);
        $this->assertInstanceOf(Lightness::class, $channel);
        $this->assertEquals(0, $channel->value());

        $channel = $color->channel(Chroma::class);
        $this->assertInstanceOf(Chroma::class, $channel);
        $this->assertEquals(.1, $channel->value());

        $channel = $color->channel(Hue::class);
        $this->assertInstanceOf(Hue::class, $channel);
        $this->assertEquals(2, $channel->value());

        $channel = $color->channel(Alpha::class);
        $this->assertInstanceOf(Alpha::class, $channel);
        $this->assertEquals(255, $channel->value());
    }

    public function testChannelNotFound(): void
    {
        $color = new Color(0, .1, 2);
        $this->expectException(InvalidArgumentException::class);
        $color->channel('none');
    }

    public function testLightnessChromaHue(): void
    {
        $color = new Color(0, .1, 2);
        $this->assertInstanceOf(Lightness::class, $color->lightness());
        $this->assertInstanceOf(Hue::class, $color->hue());
        $this->assertInstanceOf(Chroma::class, $color->chroma());
        $this->assertEquals(0, $color->lightness()->value());
        $this->assertEquals(.1, $color->chroma()->value());
        $this->assertEquals(2, $color->hue()->value());
    }

    public function testToHex(): void
    {
        $color = new Color(0.6759, 0.21747, 38.8022);
        $this->assertEquals('ff5500', $color->toHex());

        $color = new Color(0.6759, 0.21747, 38.8022, .2);
        $this->assertEquals('ff550033', $color->toHex());
    }

    public function testNormalize(): void
    {
        $color = new Color(1, -0.4, 180);
        $this->assertEquals(
            [1.0, 0, .5, 1],
            array_map(
                fn(ColorChannelInterface $channel): float => $channel->normalized(),
                $color->channels(),
            ),
        );

        $color = new Color(1, 0.4, 90);
        $this->assertEquals(
            [1.0, 1.0, .25, 1],
            array_map(
                fn(ColorChannelInterface $channel): float => $channel->normalized(),
                $color->channels(),
            ),
        );
    }

    public function testToString(): void
    {
        $color = new Color(0, .1, 2);
        $this->assertEquals('oklch(0 0.1 2)', (string) $color);
    }

    public function testToStringRoundsWithoutExponentNotation(): void
    {
        $color = new Color(.59987080170712, 2.2359581629199E-8, 89.875562354755);
        $this->assertEquals('oklch(0.6 0 89.876)', (string) $color);

        $color = new Color(.62795536061455, .25768330773616, 29.233885192343, .5);
        $this->assertEquals('oklch(0.628 0.258 29.234 / 0.5)', (string) $color);
    }

    public function testToStringCanBeParsed(): void
    {
        foreach ([[128, 128, 128, 1], [255, 255, 255, 1], [255, 0, 0, 1], [10, 200, 30, .5]] as $rgb) {
            $string = (string) (new RgbColor(...$rgb))->toColorspace(OklchColorspace::class);
            $this->assertStringNotContainsStringIgnoringCase('e', str_replace('oklch', '', $string));
            $this->assertEquals($string, (string) Color::parse($string));
        }
    }

    public function testJsonSerialize(): void
    {
        $color = new Color(0, .1, 2);
        $this->assertEquals('["oklch(0 0.1 2)"]', json_encode([$color]));
    }

    public function testToColorspace(): void
    {
        $color = new Color(0.6759, 0.21747, 38.8022);
        $converted = $color->toColorspace(Rgb::class);
        $this->assertInstanceOf(RgbColor::class, $converted);
        $this->assertEquals(
            [255, 85, 0, 255],
            array_map(
                fn(ColorChannelInterface $channel): int|float => $channel->value(),
                $converted->channels(),
            ),
        );
    }

    public function testIsGrayscale(): void
    {
        $color = new Color(0, 0, 0);
        $this->assertTrue($color->isGrayscale());

        $color = new Color(0, .1, 2);
        $this->assertFalse($color->isGrayscale());
    }

    public function testSetTransparency(): void
    {
        $color = new Color(0, 0, 0, 1);
        $result = $color->withTransparency(.2);
        $this->assertEquals(255, $color->channel(Alpha::class)->value());
        $this->assertEquals(51, $result->channel(Alpha::class)->value());
    }

    public function testDebugInfo(): void
    {
        $info = (new Color(0, .1, 2))->__debugInfo();
        $this->assertEquals('0', $info['lightness']);
        $this->assertEquals('0.1', $info['chroma']);
        $this->assertEquals('2', $info['hue']);
        $this->assertEquals('1', $info['alpha']);
    }

    public function testIsTransparent(): void
    {
        $color = new Color(0, 0, 0);
        $this->assertFalse($color->isTransparent());

        $color = new Color(0, 0, 0, 1);
        $this->assertFalse($color->isTransparent());

        $color = new Color(0, 0, 0, .5);
        $this->assertTrue($color->isTransparent());

        $color = new Color(0, 0, 0, 0);
        $this->assertTrue($color->isTransparent());
    }

    public function testIsClear(): void
    {
        $color = new Color(0, 0, 0);
        $this->assertFalse($color->isClear());

        $color = new Color(0, 0, 0, 1);
        $this->assertFalse($color->isClear());

        $color = new Color(0, 0, 0, .2);
        $this->assertFalse($color->isClear());

        $color = new Color(0, 0, 0, 0);
        $this->assertTrue($color->isClear());
    }

    public function testCreateFailsInvalidArguments(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Color::create(1000, 2000, 1000);
    }

    public function testToStringWithAlpha(): void
    {
        $color = new Color(.5, .1, 180, .5);
        $this->assertEquals('oklch(0.5 0.1 180 / 0.5)', (string) $color);
    }

    public function testConstructorWithChannelObjects(): void
    {
        $color = new Color(new Lightness(.5), new Chroma(.1), new Hue(180), new Alpha(.5));
        $this->assertEquals(.5, $color->lightness()->value());
        $this->assertEquals(.1, $color->chroma()->value());
        $this->assertEquals(180, $color->hue()->value());
        $this->assertEquals(128, $color->alpha()->value());
    }

    public function testCloneDeepCopiesChannels(): void
    {
        $original = new Color(.5, .1, 180);
        $cloned = clone $original;

        $this->assertEquals(.5, $original->lightness()->value());
        $this->assertEquals(.5, $cloned->lightness()->value());

        // Verify they are separate objects (deep clone)
        $this->assertNotSame($original->lightness(), $cloned->lightness());
        $this->assertNotSame($original->chroma(), $cloned->chroma());
        $this->assertNotSame($original->hue(), $cloned->hue());
    }
}
