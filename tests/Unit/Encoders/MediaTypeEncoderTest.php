<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Encoders;

use Generator;
use Intervention\Image\Encoders\AvifEncoder;
use Intervention\Image\Encoders\BmpEncoder;
use Intervention\Image\Encoders\GifEncoder;
use Intervention\Image\Encoders\HeicEncoder;
use Intervention\Image\Encoders\Jpeg2000Encoder;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\MediaTypeEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\TiffEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Exceptions\NotSupportedException;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\EncoderInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\MediaType;
use Intervention\Image\Origin;
use Intervention\Image\Tests\BaseTestCase;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(MediaTypeEncoder::class)]
final class MediaTypeEncoderTest extends BaseTestCase
{
    /**
     * @param $options array<string, int>
     */
    private function testEncoder(string|MediaType $mediaType, array $options = []): EncoderInterface
    {
        $encoder = new class ($mediaType, ...$options) extends MediaTypeEncoder
        {
            public function __construct(string|MediaType $mediaType, mixed ...$options)
            {
                parent::__construct($mediaType, ...$options);
            }

            public function test(string|MediaType $mediaType): EncoderInterface
            {
                return $this->encoderByMediaType($mediaType);
            }
        };

        return $encoder->test($mediaType);
    }

    #[DataProvider('targetEncoderProvider')]
    public function testEncoderByMediaType(
        string|MediaType $mediaType,
        string $targetEncoderClassname,
    ): void {
        $this->assertInstanceOf(
            $targetEncoderClassname,
            $this->testEncoder($mediaType),
        );
    }

    public static function targetEncoderProvider(): Generator
    {
        yield ['image/webp', WebpEncoder::class];
        yield ['image/avif', AvifEncoder::class];
        yield ['image/jpeg', JpegEncoder::class];
        yield ['image/bmp', BmpEncoder::class];
        yield ['image/gif', GifEncoder::class];
        yield ['image/png', PngEncoder::class];
        yield ['image/png', PngEncoder::class];
        yield ['image/tiff', TiffEncoder::class];
        yield ['image/jp2', Jpeg2000Encoder::class];
        yield ['image/heic', HeicEncoder::class];
        yield [MediaType::IMAGE_WEBP, WebpEncoder::class];
        yield [MediaType::IMAGE_AVIF, AvifEncoder::class];
        yield [MediaType::IMAGE_JPEG, JpegEncoder::class];
        yield [MediaType::IMAGE_BMP, BmpEncoder::class];
        yield [MediaType::IMAGE_GIF, GifEncoder::class];
        yield [MediaType::IMAGE_PNG, PngEncoder::class];
        yield [MediaType::IMAGE_TIFF, TiffEncoder::class];
        yield [MediaType::IMAGE_JP2, Jpeg2000Encoder::class];
        yield [MediaType::IMAGE_HEIC, HeicEncoder::class];
        yield [MediaType::IMAGE_HEIF, HeicEncoder::class];
    }

    public function testArgumentsSupportedByTargetEncoder(): void
    {
        $encoder = $this->testEncoder('image/png', ['interlaced' => true]);

        $this->assertInstanceOf(PngEncoder::class, $encoder);
        $this->assertTrue($encoder->interlaced);
    }

    public function testArgumentsNotSupportedByTargetEncoder(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Argument (quality) is not available in ' . PngEncoder::class);

        $this->testEncoder(
            'image/png',
            [
                'interlaced' => true,
                'quality' => 10, // png encoder has no quality argument
            ],
        );
    }

    public function testEncoderByFileExtensionUnknown(): void
    {
        $this->expectException(NotSupportedException::class);
        $this->testEncoder('test');
    }

    public function testEncodeWithExplicitMediaType(): void
    {
        $encoder = new MediaTypeEncoder('image/png');
        $encodedImage = Mockery::mock(EncodedImageInterface::class);

        $image = Mockery::mock(ImageInterface::class);
        $image->shouldReceive('encode')->once()->andReturn($encodedImage);

        $result = $encoder->encode($image);
        $this->assertSame($encodedImage, $result);
    }

    public function testEncodeWithNullMediaTypeFromOrigin(): void
    {
        $encoder = new MediaTypeEncoder();
        $encodedImage = Mockery::mock(EncodedImageInterface::class);

        $image = Mockery::mock(ImageInterface::class);
        $image->shouldReceive('origin')->andReturn(new Origin('image/jpeg'));
        $image->shouldReceive('encode')->once()->andReturn($encodedImage);

        $result = $encoder->encode($image);
        $this->assertSame($encodedImage, $result);
    }
}
