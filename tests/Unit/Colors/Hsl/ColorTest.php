<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Colors\Hsl;

use Intervention\Image\Colors\AbstractColor;
use Intervention\Image\Colors\Hsl\Channels\Alpha;
use PHPUnit\Framework\Attributes\CoversClass;
use Intervention\Image\Colors\Hsl\Channels\Hue;
use Intervention\Image\Colors\Hsl\Channels\Luminance;
use Intervention\Image\Colors\Hsl\Channels\Saturation;
use Intervention\Image\Colors\Hsl\Color;
use Intervention\Image\Colors\Hsl\Colorspace;
use Intervention\Image\Colors\Rgb\Color as RgbColor;
use Intervention\Image\Colors\Rgb\Colorspace as RgbColorspace;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Interfaces\ColorChannelInterface;
use Intervention\Image\Tests\BaseTestCase;
use Intervention\Image\Tests\Providers\ColorDataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;

#[CoversClass(Color::class)]
#[CoversClass(AbstractColor::class)]
final class ColorTest extends BaseTestCase
{
    public function testConstructor(): void
    {
        $color = new Color(0, 0, 0);
        $this->assertInstanceOf(Color::class, $color);
    }

    public function testCreate(): void
    {
        $color = Color::create(10, 20, 30);
        $this->assertInstanceOf(Color::class, $color);
    }

    /**
     * @param $input array<string>
     * @param $channels array<string>
     */
    #[DataProviderExternal(ColorDataProvider::class, 'hslString')]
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
        $this->assertInstanceOf(Colorspace::class, $color->colorspace());
    }

    public function testChannels(): void
    {
        $color = new Color(10, 20, 30);
        $this->assertIsArray($color->channels());
        $this->assertCount(4, $color->channels());
    }

    public function testChannel(): void
    {
        $color = new Color(10, 20, 30);
        $channel = $color->channel(Hue::class);
        $this->assertInstanceOf(Hue::class, $channel);
        $this->assertEquals(10, $channel->value());
    }

    public function testChannelNotFound(): void
    {
        $color = new Color(10, 20, 30);
        $this->expectException(InvalidArgumentException::class);
        $color->channel('none');
    }

    public function testHueSaturationLuminanceKey(): void
    {
        $color = new Color(10, 20, 30);
        $this->assertInstanceOf(Hue::class, $color->hue());
        $this->assertInstanceOf(Saturation::class, $color->saturation());
        $this->assertInstanceOf(Luminance::class, $color->luminance());
        $this->assertInstanceOf(Alpha::class, $color->alpha());
        $this->assertEquals(10, $color->hue()->value());
        $this->assertEquals(20, $color->saturation()->value());
        $this->assertEquals(30, $color->luminance()->value());
        $this->assertEquals(255, $color->alpha()->value());
    }

    public function testToHex(): void
    {
        $color = new Color(16, 100, 50);
        $this->assertEquals('ff4400', $color->toHex());
    }

    public function testNormalize(): void
    {
        $color = new Color(180, 50, 25);
        $this->assertEquals(
            [.5, 0.5, 0.25, 1],
            array_map(
                fn(ColorChannelInterface $channel): float => $channel->normalized(),
                $color->channels(),
            ),
        );
    }

    public function testToString(): void
    {
        $color = new Color(100, 50, 20);
        $this->assertEquals('hsl(100 50% 20%)', (string) $color);

        $color = new Color(100, 50, 20, .2);
        $this->assertEquals('hsl(100 50% 20% / 0.2)', (string) $color);
    }

    public function testJsonSerialize(): void
    {
        $color = new Color(100, 50, 20);
        $this->assertEquals('["hsl(100 50% 20%)"]', json_encode([$color]));

        $color = new Color(100, 50, 20, .2);
        $this->assertEquals('["hsl(100 50% 20% \/ 0.2)"]', json_encode([$color]));
    }

    public function testIsGrayscale(): void
    {
        $color = new Color(0, 1, 0);
        $this->assertTrue($color->isGrayscale());

        $color = new Color(1, 0, 0);
        $this->assertTrue($color->isGrayscale());

        $color = new Color(0, 0, 1);
        $this->assertTrue($color->isGrayscale());

        $color = new Color(0, 50, 0);
        $this->assertTrue($color->isGrayscale());

        $color = new Color(0, 50, 100);
        $this->assertTrue($color->isGrayscale());

        $color = new Color(0, 50, 1);
        $this->assertFalse($color->isGrayscale());

        $color = new Color(0, 1, 50);
        $this->assertFalse($color->isGrayscale());
    }

    public function testIsTransparent(): void
    {
        $color = new Color(0, 1, 0);
        $this->assertFalse($color->isTransparent());
    }

    public function testIsClear(): void
    {
        $color = new Color(0, 1, 0);
        $this->assertFalse($color->isClear());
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
        $info = (new Color(10, 20, 30))->__debugInfo();
        $this->assertEquals('10', $info['hue']);
        $this->assertEquals('20', $info['saturation']);
        $this->assertEquals('30', $info['luminance']);
        $this->assertEquals('1', $info['alpha']);
    }

    public function testCreateFailsInvalidArguments(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Color::create(1000, 2000, 1000);
    }

    public function testCreateWithFourArgs(): void
    {
        $color = Color::create(180, 50, 50, .5);
        $this->assertInstanceOf(Color::class, $color);
        $this->assertEquals(180, $color->hue()->value());
        $this->assertEquals(50, $color->saturation()->value());
        $this->assertEquals(50, $color->luminance()->value());
        $this->assertEquals(128, $color->alpha()->value());
    }

    public function testIsTransparentTrue(): void
    {
        $color = new Color(0, 50, 50, .5);
        $this->assertTrue($color->isTransparent());
    }

    public function testIsClearTrue(): void
    {
        $color = new Color(0, 50, 50, 0);
        $this->assertTrue($color->isClear());
    }

    public function testConstructorWithChannelObjects(): void
    {
        $color = new Color(new Hue(180), new Saturation(50), new Luminance(50), new Alpha(.5));
        $this->assertEquals(180, $color->hue()->value());
        $this->assertEquals(50, $color->saturation()->value());
        $this->assertEquals(50, $color->luminance()->value());
        $this->assertEquals(128, $color->alpha()->value());
    }

    public function testCloneDeepCopiesChannels(): void
    {
        $original = new Color(180, 50, 50);
        $cloned = clone $original;

        $this->assertEquals(180, $original->hue()->value());
        $this->assertEquals(180, $cloned->hue()->value());

        // Verify they are separate objects (deep clone)
        $this->assertNotSame($original->hue(), $cloned->hue());
        $this->assertNotSame($original->saturation(), $cloned->saturation());
        $this->assertNotSame($original->luminance(), $cloned->luminance());
    }

    public function testToColorspace(): void
    {
        $color = new Color(16, 100, 50);
        $result = $color->toColorspace(RgbColorspace::class);
        $this->assertInstanceOf(RgbColor::class, $result);
    }

    public function testToColorspaceWithObject(): void
    {
        $color = new Color(16, 100, 50);
        $result = $color->toColorspace(new RgbColorspace());
        $this->assertInstanceOf(RgbColor::class, $result);
    }

    public function testToColorspaceFailsInvalidClass(): void
    {
        $color = new Color(0, 0, 0);
        $this->expectException(InvalidArgumentException::class);
        $color->toColorspace('NonExistentClass');
    }

    public function testToColorspaceFailsNonColorspaceClass(): void
    {
        $color = new Color(0, 0, 0);
        $this->expectException(InvalidArgumentException::class);
        $color->toColorspace(\stdClass::class);
    }

    public function testWithBrightnessPositive(): void
    {
        $color = new Color(0, 100, 50);
        $result = $color->withBrightness(20);
        $this->assertInstanceOf(Color::class, $result);
        $this->assertNotSame($color, $result);

        // Luminance should increase, hue and saturation should stay the same
        $this->assertEquals(0, $result->channel(Hue::class)->value());
        $this->assertGreaterThan(50, $result->channel(Luminance::class)->value());
    }

    public function testWithBrightnessZero(): void
    {
        $color = new Color(180, 50, 50);
        $result = $color->withBrightness(0);
        $this->assertInstanceOf(Color::class, $result);
        $this->assertEquals(180, $result->channel(Hue::class)->value());
        $this->assertEquals(50, $result->channel(Saturation::class)->value());
        $this->assertEquals(50, $result->channel(Luminance::class)->value());
    }

    public function testWithBrightnessPreservesAlpha(): void
    {
        $color = new Color(0, 100, 50, .5);
        $result = $color->withBrightness(20);
        $this->assertEquals($color->channel(Alpha::class)->value(), $result->channel(Alpha::class)->value());
    }

    public function testWithBrightnessInvalidLevelAbove(): void
    {
        $color = new Color(0, 100, 50);
        $this->expectException(InvalidArgumentException::class);
        $color->withBrightness(101);
    }

    public function testWithBrightnessInvalidLevelBelow(): void
    {
        $color = new Color(0, 100, 50);
        $this->expectException(InvalidArgumentException::class);
        $color->withBrightness(-101);
    }

    public function testWithBrightnessNegative(): void
    {
        $color = new Color(0, 100, 50);
        $result = $color->withBrightness(-20);
        $this->assertInstanceOf(Color::class, $result);
        $this->assertNotSame($color, $result);

        // Luminance should decrease
        $this->assertEquals(0, $result->channel(Hue::class)->value());
        $this->assertLessThan(50, $result->channel(Luminance::class)->value());
    }

    public function testWithSaturationPositive(): void
    {
        $color = new Color(0, 50, 50);
        $result = $color->withSaturation(20);
        $this->assertInstanceOf(Color::class, $result);
        $this->assertNotSame($color, $result);

        // Saturation should increase
        $this->assertGreaterThan(50, $result->channel(Saturation::class)->value());
    }

    public function testWithSaturationInvalidLevelAbove(): void
    {
        $color = new Color(0, 100, 50);
        $this->expectException(InvalidArgumentException::class);
        $color->withSaturation(101);
    }

    public function testWithSaturationInvalidLevelBelow(): void
    {
        $color = new Color(0, 100, 50);
        $this->expectException(InvalidArgumentException::class);
        $color->withSaturation(-101);
    }

    public function testWithSaturationNegative(): void
    {
        $color = new Color(0, 100, 50);
        $result = $color->withSaturation(-20);
        $this->assertInstanceOf(Color::class, $result);
        $this->assertNotSame($color, $result);

        // Saturation should decrease
        $this->assertLessThan(100, $result->channel(Saturation::class)->value());
    }

    public function testWithSaturationFullNegative(): void
    {
        $color = new Color(0, 100, 50);
        $result = $color->withSaturation(-100);
        $this->assertInstanceOf(Color::class, $result);
        $this->assertEquals(0, $result->channel(Saturation::class)->value());
    }

    public function testInvert(): void
    {
        $color = new Color(0, 100, 50);
        $result = $color->withInversion();
        $this->assertInstanceOf(Color::class, $result);
        $this->assertNotSame($color, $result);
    }

    public function testInvertPreservesAlpha(): void
    {
        $color = new Color(0, 100, 50, .5);
        $result = $color->withInversion();
        $this->assertEquals($color->channel(Alpha::class)->value(), $result->channel(Alpha::class)->value());
    }
}
