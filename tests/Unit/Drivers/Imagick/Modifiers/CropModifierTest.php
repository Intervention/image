<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Drivers\Imagick\Modifiers;

use Intervention\Image\Alignment;
use Intervention\Image\Colors\Cmyk\Colorspace as Cmyk;
use Intervention\Image\Colors\Profile;
use Intervention\Image\Modifiers\CropModifier;
use Intervention\Image\Tests\ImagickTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresPhpExtension('imagick')]
#[CoversClass(\Intervention\Image\Modifiers\CropModifier::class)]
#[CoversClass(\Intervention\Image\Drivers\Imagick\Modifiers\CropModifier::class)]
final class CropModifierTest extends ImagickTestCase
{
    public function testModify(): void
    {
        $image = $this->readTestImage('blocks.png');
        $image = $image->modify(new CropModifier(200, 200, 0, 0, 'ffffff', Alignment::BOTTOM_RIGHT));
        $this->assertEquals(200, $image->width());
        $this->assertEquals(200, $image->height());
        $this->assertColor(255, 0, 0, 255, $image->colorAt(5, 5));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(100, 100));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(190, 190));
    }

    public function testModifyExtend(): void
    {
        $image = $this->readTestImage('blocks.png');
        $image = $image->modify(new CropModifier(800, 100, -10, -10, 'ff0000', Alignment::TOP_LEFT));
        $this->assertEquals(800, $image->width());
        $this->assertEquals(100, $image->height());
        $this->assertColor(255, 0, 0, 255, $image->colorAt(9, 9));
        $this->assertColor(0, 0, 255, 255, $image->colorAt(16, 16));
        $this->assertColor(0, 0, 255, 255, $image->colorAt(445, 16));
        $this->assertTransparency($image->colorAt(460, 16));
    }

    public function testModifySinglePixel(): void
    {
        $image = $this->createTestImage(1, 1);
        $this->assertEquals(1, $image->width());
        $this->assertEquals(1, $image->height());
        $image->modify(new CropModifier(3, 3, 0, 0, 'ff0', Alignment::CENTER));
        $this->assertEquals(3, $image->width());
        $this->assertEquals(3, $image->height());
        $this->assertColor(255, 255, 0, 255, $image->colorAt(0, 0));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(1, 1));
        $this->assertColor(255, 255, 0, 255, $image->colorAt(2, 2));
    }

    public function testModifyKeepsColorspace(): void
    {
        $image = $this->readTestImage('cmyk.jpg');
        $this->assertInstanceOf(Cmyk::class, $image->colorspace());
        $image = $image->modify(new CropModifier(800, 100, -10, -10, 'ff0000'));
        $this->assertInstanceOf(Cmyk::class, $image->colorspace());
    }

    public function testModifyKeepsResolution(): void
    {
        $image = $this->readTestImage('300dpi.png');
        $units = $image->core()->native()->getImageUnits();
        $this->assertEquals(300, round($image->resolution()->perInch()->x()));
        $image = $image->modify(new CropModifier(800, 100, -10, -10, 'ff0000'));
        $this->assertEquals(300, round($image->resolution()->perInch()->x()));
        $this->assertEquals($units, $image->core()->native()->getImageUnits());
    }

    public function testCropPreservesIccProfile(): void
    {
        $profile = (string) $this->readTestImage('test.jpg')->profile();
        $image = $this->createTestImage(8, 6)->setProfile(new Profile($profile));

        $image->crop(4, 3, 2, 1);

        $this->assertSame($profile, (string) $image->profile());
        $this->assertColor(255, 0, 0, 255, $image->colorAt(2, 1));
    }

    public function testCropIgnoresInvalidIccProfile(): void
    {
        $image = $this->createTestImage(8, 6);
        // Inject malformed metadata without using the validating profile modifier.
        $image->core()->native()->setImageProfile('icc', str_repeat('x', 128));

        $image->crop(4, 3, 2, 1);

        $this->assertSame(4, $image->width());
        $this->assertSame(3, $image->height());
        $this->assertEmpty($image->core()->native()->getImageProfiles('icc'));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(2, 1));
    }

    public function testHalfTransparent(): void
    {
        $image = $this->createTestImage(16, 16);
        $image->modify(new CropModifier(32, 32, 0, 0, '00f3', Alignment::CENTER));
        $this->assertEquals(32, $image->width());
        $this->assertEquals(32, $image->height());
        $this->assertColor(0, 0, 255, 51, $image->colorAt(5, 5));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(16, 5));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(30, 5));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(5, 16));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(16, 16));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(30, 16));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(5, 30));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(16, 30));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(30, 30));
    }

    public function testMergeTransparentBackgrounds(): void
    {
        $image = $this->createTestImage(1, 1)->fill('f00');
        $this->assertEquals(1, $image->width());
        $this->assertEquals(1, $image->height());
        $image->modify(new CropModifier(3, 3, 0, 0, '00f3', Alignment::CENTER));
        $this->assertEquals(3, $image->width());
        $this->assertEquals(3, $image->height());
        $this->assertColor(0, 0, 255, 51, $image->colorAt(0, 0), 1);
        $this->assertColor(255, 0, 0, 255, $image->colorAt(1, 1));
        $this->assertColor(0, 0, 255, 51, $image->colorAt(2, 2), 1);
    }
}
