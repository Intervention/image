<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Drivers\Imagick\Decoders;

use Imagick;
use ImagickPixel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Intervention\Image\Colors\Rgb\Colorspace as RgbColorspace;
use Intervention\Image\Drivers\Imagick\Decoders\NativeObjectDecoder;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Image;
use Intervention\Image\Tests\BaseTestCase;
use Intervention\Image\Tests\Resource;

#[RequiresPhpExtension('imagick')]
#[CoversClass(NativeObjectDecoder::class)]
final class NativeObjectDecoderTest extends BaseTestCase
{
    protected NativeObjectDecoder $decoder;

    protected function setUp(): void
    {
        $this->decoder = new NativeObjectDecoder();
        $this->decoder->setDriver(new Driver());
    }

    public function testDecode(): void
    {
        $native = new Imagick();
        $native->newImage(3, 2, new ImagickPixel('red'), 'png');
        $result = $this->decoder->decode($native);

        $this->assertInstanceOf(Image::class, $result);
    }

    #[DataProvider('decodeDoesNotModifyGivenObjectDataProvider')]
    public function testDecodeDoesNotModifyGivenObject(string $format): void
    {
        $native = new Imagick();
        $native->newPseudoImage(4, 3, 'gradient:red-blue');
        $native->setImageFormat($format);

        $result = $this->decoder->decode($native);
        $this->assertNotSame($native, $result->core()->native());

        $result->resize(1, 1)->brightness(50);
        $this->assertEquals(4, $native->getImageWidth());
        $this->assertEquals('ff0000', $this->decoder->decode($native)->colorAt(0, 0)->toHex());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function decodeDoesNotModifyGivenObjectDataProvider(): array
    {
        return [
            'png' => ['png'],
            'jpeg' => ['jpeg'],
        ];
    }

    #[DataProvider('decodeIgnoresPageGeometryOfPngDataProvider')]
    public function testDecodeIgnoresPageGeometryOfPng(string $format, string $type, string $data): void
    {
        $native = $this->readPngWithChunk($format, $type, $data);
        $page = $native->getImagePage();

        $result = $this->decoder->decode($native);
        $this->assertEquals(4, $result->width());
        $this->assertEquals(3, $result->height());
        $this->assertColor(255, 0, 0, 255, $result->colorAt(0, 0));
        $this->assertColor(0, 0, 255, 255, $result->colorAt(3, 2));
        $this->assertEquals(
            ['width' => 4, 'height' => 3, 'x' => 0, 'y' => 0],
            $result->core()->native()->getImagePage(),
        );
        $this->assertEquals($page, $native->getImagePage());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function decodeIgnoresPageGeometryOfPngDataProvider(): array
    {
        $chunks = [
            'offset' => ['oFFs', pack('NNC', 2, 1, 0)],
            'canvas' => ['caNv', pack('NNNN', 10, 8, 2, 1)],
            'virtual page' => ['vpAg', pack('NNC', 10, 8, 0)],
        ];

        $data = [];
        foreach (['png24' => 'truecolor', 'png8' => 'palette'] as $format => $name) {
            foreach ($chunks as $chunk => [$type, $bytes]) {
                $data[$name . ' with ' . $chunk] = [$format, $type, $bytes];
            }
        }

        return $data;
    }

    #[DataProvider('decodeIgnoresPageGeometryOfPngVariantDataProvider')]
    public function testDecodeIgnoresPageGeometryOfPngVariant(string $format): void
    {
        // ImageMagick 7 sets these formats from the extension of a decoded file
        $native = $this->readPngWithChunk('png24', 'caNv', pack('NNNN', 10, 8, 2, 1));
        $native->setImageFormat($format);
        $this->assertEquals(strtoupper($format), $native->getImageFormat());

        $result = $this->decoder->decode($native);
        $this->assertEquals(4, $result->width());
        $this->assertEquals(3, $result->height());
        $this->assertColor(255, 0, 0, 255, $result->colorAt(0, 0));
        $this->assertColor(0, 0, 255, 255, $result->colorAt(3, 2));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function decodeIgnoresPageGeometryOfPngVariantDataProvider(): array
    {
        return [
            'png8' => ['png8'],
            'png24' => ['png24'],
            'png32' => ['png32'],
            'png48' => ['png48'],
            'png64' => ['png64'],
            'png00' => ['png00'],
        ];
    }

    public function testDecodeRendersFramesOfPngOntoVirtualCanvas(): void
    {
        $native = new Imagick();
        $native->newImage(4, 3, new ImagickPixel('red'), 'png');
        $native->setImagePage(10, 8, 2, 1);
        $native->newImage(4, 3, new ImagickPixel('blue'), 'png');
        $native->setImagePage(10, 8, 4, 3);

        $result = $this->decoder->decode($native);
        $this->assertCount(2, $result);
        foreach ($result as $frame) {
            $this->assertEquals(10, $frame->size()->width());
            $this->assertEquals(8, $frame->size()->height());
        }
        $this->assertColor(255, 0, 0, 255, $result->colorAt(2, 1));
        $this->assertColor(255, 0, 0, 255, $result->colorAt(2, 1, 1));
        $this->assertColor(0, 0, 255, 255, $result->colorAt(7, 5, 1));
    }

    public function testDecodeRendersSingleFrameOntoVirtualCanvas(): void
    {
        // a truecolor image is only coalesced because of its page geometry
        $native = new Imagick();
        $native->newPseudoImage(4, 3, 'gradient:red-blue');
        $native->setImageFormat('bmp');
        $native->setImagePage(10, 8, 2, 1);

        $result = $this->decoder->decode($native);
        $this->assertEquals(10, $result->width());
        $this->assertEquals(8, $result->height());
        $this->assertColor(255, 0, 0, 255, $result->colorAt(2, 1));
        $this->assertColor(0, 0, 255, 255, $result->colorAt(5, 3));
        // the canvas color outside of the frame depends on the ImageMagick version
        $this->assertNotEquals('ff0000', $result->colorAt(1, 1)->toHex());
        $this->assertNotEquals('0000ff', $result->colorAt(6, 3)->toHex());
    }

    public function testDecodeNormalizesYcbcrColorspaceToSrgb(): void
    {
        // Older ImageMagick reports decoded AVIF/HEIF images in a YCbCr
        // colorspace and does not normalize it. The decoder must convert it to
        // sRGB, otherwise colorspace analysis and pixel reads operate on raw
        // luma/chroma values (here the color would come back roughly as
        // rgb(254, 128, 128) instead of the original).
        $native = new Imagick();
        $native->newImage(3, 2, new ImagickPixel('rgb(80, 160, 240)'), 'png');
        $native->transformImageColorspace(Imagick::COLORSPACE_YCBCR);

        $result = $this->decoder->decode($native);

        $this->assertInstanceOf(RgbColorspace::class, $result->colorspace());
        $this->assertColor(80, 160, 240, 255, $result->colorAt(0, 0), tolerance: 2);
    }

    public function testDecodeRemovesGrayProfileOfGrayscaleImage(): void
    {
        $native = Resource::create('profile_gray.png')->imageObject(Driver::class)->core()->native();
        $result = $this->decoder->decode($native);
        $this->assertInstanceOf(RgbColorspace::class, $result->colorspace());
        $this->assertArrayNotHasKey('icc', $result->core()->native()->getImageProfiles('icc'));
    }

    public function testDecodeKeepsRgbProfile(): void
    {
        $native = Resource::create('profile_rgb.png')->imageObject(Driver::class)->core()->native();
        $result = $this->decoder->decode($native);
        $this->assertInstanceOf(RgbColorspace::class, $result->colorspace());
        $this->assertArrayHasKey('icc', $result->core()->native()->getImageProfiles('icc'));
    }

    /**
     * Read a 4x3 PNG image with a gradient from red to blue, which contains
     * the given chunk between its IHDR chunk and its image data.
     */
    private function readPngWithChunk(string $format, string $type, string $data): Imagick
    {
        $source = new Imagick();
        $source->newPseudoImage(4, 3, 'gradient:red-blue');
        $source->setImageFormat($format);
        $blob = $source->getImageBlob();

        // insert the chunk after the signature (8 bytes) and the IHDR chunk (25 bytes)
        $chunk = pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $native = new Imagick();
        $native->readImageBlob(substr($blob, 0, 33) . $chunk . substr($blob, 33));

        $this->assertNotEquals(
            ['width' => 4, 'height' => 3, 'x' => 0, 'y' => 0],
            $native->getImagePage(),
            'ImageMagick did not read a page geometry from the ' . $type . ' chunk',
        );

        return $native;
    }
}
