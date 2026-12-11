<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Drivers\Imagick\Modifiers;

use Generator;
use Imagick;
use Intervention\Image\Drivers\Imagick\Modifiers\StripMetaModifier;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Format;
use Intervention\Image\Interfaces\EncodedImageInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Intervention\Image\Tests\ImagickTestCase;

#[RequiresPhpExtension('imagick')]
#[CoversClass(StripMetaModifier::class)]
final class StripMetaModifierTest extends ImagickTestCase
{
    /**
     * Decode the given encoded image again to inspect what the encoder
     * actually wrote instead of what is left on the wand.
     */
    private function decodeAgain(EncodedImageInterface $encoded): Imagick
    {
        $imagick = new Imagick();
        $imagick->readImageBlob((string) $encoded);

        return $imagick;
    }

    public function testApply(): void
    {
        $image = $this->readTestImage('exif.jpg');
        $this->assertEquals('Oliver Vogel', $image->exif('IFD0.Artist'));
        $image->modify(new StripMetaModifier());
        $this->assertNull($image->exif('IFD0.Artist'));
        $result = $image->encodeUsingFormat(Format::JPEG);
        $this->assertArrayNotHasKey('Artist', exif_read_data($result->toStream()));
    }

    public function testApplyAnimated(): void
    {
        $image = $this->createTestAnimation();

        foreach ($image as $key => $frame) {
            $frame->native()->setImageProperty('comment', 'frame ' . $key);
        }

        $image->modify(new StripMetaModifier());

        $this->assertEquals(3, count($image));

        foreach ($image as $key => $frame) {
            $this->assertEmpty(
                $frame->native()->getImageProperty('comment'),
                'Frame ' . $key . ' kept its meta data',
            );
            $this->assertNull(
                $frame->native()->getImageArtifact('png:exclude-chunk'),
                'Frame ' . $key . ' kept the artifact left behind by stripImage()',
            );
        }
    }

    public function testApplyAnimatedKeepsIccProfiles(): void
    {
        $profile = $this->readTestImage('test.jpg')->core()->native()->getImageProfiles('icc')['icc'];

        $image = $this->createTestAnimation();
        foreach ($image as $frame) {
            $frame->native()->setImageProperty('comment', 'strip me');
            $frame->native()->profileImage('icc', $profile);
        }

        $image->modify(new StripMetaModifier());

        // stripImage() drops the profile along with the rest, so the modifier
        // reads it back per frame and re-applies it afterwards
        foreach ($image as $key => $frame) {
            $this->assertEmpty(
                $frame->native()->getImageProperty('comment'),
                'Frame ' . $key . ' kept its meta data',
            );
            $this->assertEquals(
                $profile,
                $frame->native()->getImageProfiles('icc')['icc'] ?? null,
                'Frame ' . $key . ' lost its icc profile',
            );
        }
    }

    public function testApplyKeepsIccProfileInEncodedPng(): void
    {
        $image = $this->readTestImage('test.jpg');
        $profile = $image->core()->native()->getImageProfiles('icc')['icc'];
        $this->assertNotEmpty($profile);

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertEquals($profile, $result->getImageProfiles('icc')['icc'] ?? null);
    }

    public function testApplyKeepsEncoderHintProperties(): void
    {
        // "png:" and "jpeg:" properties are hints for the encoders, the sweep
        // of the property cache has to leave them alone
        $jpeg = $this->readTestImage('exif.jpg');
        $png = $this->readTestImage('rgb.png');
        $this->assertNotEmpty($jpeg->core()->native()->getImageProperty('jpeg:sampling-factor'));
        $this->assertNotEmpty(preg_grep('/^png:/', array_keys($png->core()->native()->getImageProperties())));

        $jpeg->modify(new StripMetaModifier());
        $png->modify(new StripMetaModifier());

        $this->assertNotEmpty(
            $jpeg->core()->native()->getImageProperty('jpeg:sampling-factor'),
            'The sweep removed the jpeg encoder hints',
        );
        $this->assertNotEmpty(
            preg_grep('/^png:/', array_keys($png->core()->native()->getImageProperties())),
            'The sweep removed the png encoder hints',
        );
    }

    public function testApplyRemovesMetaDataFromEncodedPng(): void
    {
        $image = $this->readTestImage('exif.jpg');

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertEmpty(
            preg_grep('/^exif:/', array_keys($result->getImageProperties())),
            'Encoded png carries exif meta data',
        );
    }

    public function testApplyRemovesMetaDataHiddenFromPropertyEnumeration(): void
    {
        // Imagick::getImageProperties() does not report properties whose name
        // starts with "[", but the png encoder writes them out all the same
        $image = $this->readTestImage('test.jpg');
        $image->core()->native()->setImageProperty('[hidden', 'meta data');

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertFalse($result->getImageProperty('[hidden'), 'Encoded png carries hidden meta data');
    }

    public function testApplyRemovesHiddenMetaDataWithEqualsInName(): void
    {
        $image = $this->readTestImage('test.jpg');
        $image->core()->native()->setImageProperty('[=x', 'meta data');
        $image->core()->native()->setImageProperty('[x=y', 'meta=data');

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertFalse($result->getImageProperty('[=x'), 'Encoded png carries hidden meta data');
        $this->assertFalse($result->getImageProperty('[x=y'), 'Encoded png carries hidden meta data');
    }

    public function testApplyRemovesHiddenMetaDataWithComplexValue(): void
    {
        $image = $this->readTestImage('test.jpg');
        $image->core()->native()->setImageProperty('[x=y', "line1\nline2=still-value\r\nline3");

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertFalse($result->getImageProperty('[x=y'), 'Encoded png carries hidden meta data');
    }

    public function testApplyRemovesHiddenMetaDataWithValueReadingLikeAnotherEntry(): void
    {
        $image = $this->readTestImage('test.jpg');
        $image->core()->native()->setImageProperty('[a', "1\n[b=2");
        $image->core()->native()->setImageProperty('[b', '2');

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertFalse($result->getImageProperty('[a'), 'Encoded png carries hidden meta data');
        $this->assertFalse($result->getImageProperty('[b'), 'Encoded png carries hidden meta data');
    }

    public function testApplyRemovesHiddenMetaDataWithLongValueInLinearTime(): void
    {
        // a value made of "=" must not be searched for the end of the name,
        // trying every "=" of it takes seconds at this size
        $image = $this->readTestImage('test.jpg');
        $image->core()->native()->setImageProperty('[x', str_repeat('=', 400000));

        $start = hrtime(true);
        $image->modify(new StripMetaModifier());
        $seconds = (hrtime(true) - $start) / 1e9;

        $this->assertLessThan(1, $seconds, 'Stripping took ' . round($seconds, 2) . ' seconds');

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertFalse($result->getImageProperty('[x'), 'Encoded png carries hidden meta data');
    }

    /**
     * Hidden properties that are resolved, so the icc profile must be kept.
     */
    public static function resolvedHiddenPropertyDataProvider(): Generator
    {
        yield 'empty value' => ['[x', ''];
        yield 'value ending with a line break' => ['[x', "meta data\n"];
        yield 'line break in name' => ["[x\ny", 'meta data'];
        yield 'longest name' => ['[' . str_repeat('x=', 39), 'meta=data'];
    }

    #[DataProvider('resolvedHiddenPropertyDataProvider')]
    public function testApplyRemovesHiddenMetaDataAndKeepsIccProfile(string $name, string $value): void
    {
        $image = $this->readTestImage('test.jpg');
        $profile = $image->core()->native()->getImageProfiles('icc')['icc'];
        $image->core()->native()->setImageProperty($name, $value);

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertFalse($result->getImageProperty($name), 'Encoded png carries hidden meta data');
        $this->assertEquals($profile, $result->getImageProfiles('icc')['icc'] ?? null);
    }

    public function testApplyKeepsIccProfileWithPreservedPropertiesSharingName(): void
    {
        // preserved properties are never looked up, a name that is the start
        // of another one must not be taken for it
        $image = $this->readTestImage('test.jpg');
        $profile = $image->core()->native()->getImageProfiles('icc')['icc'];
        $image->core()->native()->setImageProperty('png:a', 'b=c');
        $image->core()->native()->setImageProperty('png:a=b', "c\nd");

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertEquals($profile, $result->getImageProfiles('icc')['icc'] ?? null);
    }

    public function testApplyKeepsHiddenMetaDataWithTooLongNameOutOfEncodedPng(): void
    {
        // a name longer than any png keyword is not looked up, the png encoder
        // is kept from writing it and whatever is listed after it instead
        $name = '[' . str_repeat('x', 100);
        $image = $this->readTestImage('test.jpg');
        $image->core()->native()->setImageProperty($name, 'meta data');
        $image->core()->native()->setImageProperty('[z', 'meta data');

        $image->modify(new StripMetaModifier());

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertFalse($result->getImageProperty($name), 'Encoded png carries hidden meta data');
        $this->assertFalse($result->getImageProperty('[z'), 'Encoded png carries hidden meta data');
    }

    public function testApplyKeepsUltraHdrGainMapProfile(): void
    {
        $image = $this->createTestAnimation();
        foreach ($image as $frame) {
            $frame->native()->setImageProperty('comment', 'strip me');
            $frame->native()->profileImage('hdrgm', 'fake gain map data');
            $frame->native()->setImageProperty('hdrgm:GainMapMax', '1,1,1');
        }

        $image->modify(new StripMetaModifier());

        foreach ($image as $key => $frame) {
            $this->assertEmpty(
                $frame->native()->getImageProperty('comment'),
                'Frame ' . $key . ' kept its meta data',
            );
            $this->assertEquals(
                'fake gain map data',
                $frame->native()->getImageProfiles('hdrgm')['hdrgm'] ?? null,
                'Frame ' . $key . ' lost its ultra hdr gain map profile',
            );
            $this->assertEquals(
                '1,1,1',
                $frame->native()->getImageProperty('hdrgm:GainMapMax'),
                'Frame ' . $key . ' lost its ultra hdr gain map metadata',
            );
        }
    }

    public function testApplyDoesNotAffectLaterPngEncoding(): void
    {
        // the modifier runs on the image itself, so anything it leaves behind
        // on the wand is still there when the same image is encoded again
        $image = $this->readTestImage('test.jpg');
        $profile = $image->core()->native()->getImageProfiles('icc')['icc'];
        $this->assertNotEmpty($profile);

        $image->encode(new JpegEncoder(strip: true));

        $result = $this->decodeAgain($image->encode(new PngEncoder()));

        $this->assertEquals($profile, $result->getImageProfiles('icc')['icc'] ?? null);
    }
}
