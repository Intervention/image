<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Colors\Oklab;

use Intervention\Image\Colors\Oklab\Channels\A;
use Intervention\Image\Colors\Oklab\Channels\Alpha;
use Intervention\Image\Colors\Oklab\Channels\B;
use PHPUnit\Framework\Attributes\CoversClass;
use Intervention\Image\Colors\Oklab\Colorspace as OklabColorspace;
use Intervention\Image\Colors\Oklab\Channels\Lightness;
use Intervention\Image\Colors\Oklab\Color;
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
        $color = Color::create(.51, .1, -.2);
        $this->assertInstanceOf(Color::class, $color);
        $this->assertEquals(
            [.51, .1, -.2, 255],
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
    #[DataProviderExternal(ColorDataProvider::class, 'oklabString')]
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
        $this->assertInstanceOf(OklabColorspace::class, $color->colorspace());
    }

    public function testChannels(): void
    {
        $color = new Color(0, .1, .2);
        $this->assertIsArray($color->channels());
        $this->assertCount(4, $color->channels());
    }

    public function testChannel(): void
    {
        $color = new Color(0, .1, .2);

        $channel = $color->channel(Lightness::class);
        $this->assertInstanceOf(Lightness::class, $channel);
        $this->assertEquals(0, $channel->value());

        $channel = $color->channel(A::class);
        $this->assertInstanceOf(A::class, $channel);
        $this->assertEquals(.1, $channel->value());

        $channel = $color->channel(B::class);
        $this->assertInstanceOf(B::class, $channel);
        $this->assertEquals(.2, $channel->value());
    }

    public function testChannelNotFound(): void
    {
        $color = new Color(0, .1, .2);
        $this->expectException(InvalidArgumentException::class);
        $color->channel('none');
    }

    public function testLightnessAB(): void
    {
        $color = new Color(0, .1, .2);
        $this->assertInstanceOf(Lightness::class, $color->lightness());
        $this->assertInstanceOf(A::class, $color->a());
        $this->assertInstanceOf(B::class, $color->b());
        $this->assertEquals(0, $color->lightness()->value());
        $this->assertEquals(.1, $color->a()->value());
        $this->assertEquals(.2, $color->b()->value());
    }

    public function testToHex(): void
    {
        $color = new Color(0.64905124115, 0.19974263609074, 0.13044605841927);
        $this->assertEquals('ff3700', $color->toHex());

        $color = new Color(0.64905124115, 0.19974263609074, 0.13044605841927, .2);
        $this->assertEquals('ff370033', $color->toHex());
    }

    public function testNormalize(): void
    {
        $color = new Color(1, .2, -0.4);
        $this->assertEquals(
            [1.0, 0.7500000000000001, 0.0, 1],
            array_map(
                fn(ColorChannelInterface $channel): float => $channel->normalized(),
                $color->channels(),
            ),
        );

        $color = new Color(0, 0, 0);
        $this->assertEquals(
            [0, 0.5, 0.5, 1],
            array_map(
                fn(ColorChannelInterface $channel): float => $channel->normalized(),
                $color->channels(),
            ),
        );

        $color = new Color(0, 0, 0, .5);
        $this->assertEquals(
            [0, 0.5, 0.5, 0.5019607843137255],
            array_map(
                fn(ColorChannelInterface $channel): float => $channel->normalized(),
                $color->channels(),
            ),
        );
    }

    public function testToString(): void
    {
        $color = new Color(0, .1, -0.2);
        $this->assertEquals('oklab(0 0.1 -0.2)', (string) $color);
    }

    public function testToStringRoundsWithoutExponentNotation(): void
    {
        $color = new Color(.59987080170712, 4.8561543675163E-11, -2.2359528895066E-8);
        $this->assertEquals('oklab(0.6 0 0)', (string) $color);

        $color = new Color(.62795536061455, .22486306106597, .12584629853074, .5);
        $this->assertEquals('oklab(0.628 0.225 0.126 / 0.5)', (string) $color);
    }

    public function testToStringFromRgb(): void
    {
        $gray = new RgbColor(128, 128, 128);
        $this->assertEquals('oklab(0.6 0 0)', (string) $gray->toColorspace(OklabColorspace::class));
        $white = new RgbColor(255, 255, 255);
        $this->assertEquals('oklab(1 0 0)', (string) $white->toColorspace(OklabColorspace::class));
        $black = new RgbColor(0, 0, 0);
        $this->assertEquals('oklab(0 0 0)', (string) $black->toColorspace(OklabColorspace::class));
    }

    public function testToStringCanBeParsed(): void
    {
        foreach ([[128, 128, 128, 1], [255, 255, 255, 1], [255, 0, 0, 1], [10, 200, 30, .5]] as $rgb) {
            $string = (string) (new RgbColor(...$rgb))->toColorspace(OklabColorspace::class);
            $this->assertStringNotContainsStringIgnoringCase('e', str_replace('oklab', '', $string));
            $this->assertEquals($string, (string) Color::parse($string));
        }
    }

    public function testJsonSerialize(): void
    {
        $color = new Color(0, .1, -0.2);
        $this->assertEquals('["oklab(0 0.1 -0.2)"]', json_encode([$color]));
    }

    public function testToColorspace(): void
    {
        $color = new Color(0.64905124115, 0.19974263609074, 0.13044605841927);
        $converted = $color->toColorspace(Rgb::class);
        $this->assertInstanceOf(RgbColor::class, $converted);
        $this->assertEquals(
            [255, 55, 0, 255],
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

        $color = new Color(.5, .10, -0.2);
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
        $info = (new Color(0, .1, .2))->__debugInfo();
        $this->assertEquals('0', $info['lightness']);
        $this->assertEquals('0.1', $info['a']);
        $this->assertEquals('0.2', $info['b']);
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
        Color::create(100, 2000, 1000);
    }

    public function testConstructorWithChannelObjects(): void
    {
        $color = new Color(new Lightness(.5), new A(.1), new B(-.2), new Alpha(.5));
        $this->assertEquals(.5, $color->lightness()->value());
        $this->assertEquals(.1, $color->a()->value());
        $this->assertEquals(-.2, $color->b()->value());
        $this->assertEquals(128, $color->alpha()->value());
    }

    public function testCloneDeepCopiesChannels(): void
    {
        $original = new Color(.5, .1, -.2);
        $cloned = clone $original;

        $this->assertEquals(.5, $original->lightness()->value());
        $this->assertEquals(.5, $cloned->lightness()->value());

        // Verify they are separate objects (deep clone)
        $this->assertNotSame($original->lightness(), $cloned->lightness());
        $this->assertNotSame($original->a(), $cloned->a());
        $this->assertNotSame($original->b(), $cloned->b());
    }
}
