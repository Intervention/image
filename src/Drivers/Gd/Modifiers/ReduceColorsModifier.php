<?php

declare(strict_types=1);

namespace Intervention\Image\Drivers\Gd\Modifiers;

use Intervention\Image\Drivers\Gd\Cloner;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Exceptions\ModifierException;
use Intervention\Image\Exceptions\StateException;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\SpecializedInterface;
use Intervention\Image\Modifiers\ReduceColorsModifier as GenericReduceColorsModifier;
use Intervention\Image\Colors\Rgb\Color as RgbColor;
use Intervention\Image\Exceptions\DriverException;

class ReduceColorsModifier extends GenericReduceColorsModifier implements SpecializedInterface
{
    /**
     * {@inheritdoc}
     *
     * @see ModifierInterface::apply()
     *
     * @throws InvalidArgumentException
     * @throws StateException
     * @throws ModifierException
     * @throws DriverException
     */
    public function apply(ImageInterface $image): ImageInterface
    {
        if ($this->limit <= 0) {
            throw new InvalidArgumentException('Quantization limit must be greater than 0');
        }

        // no color reduction if the limit is higher than the colors in the img
        $colorCount = imagecolorstotal($image->core()->native());
        if ($colorCount > 0 && $this->limit > $colorCount) {
            return $image;
        }

        $width = $image->width();
        $height = $image->height();
        $backgroundColor = $this->backgroundColor($image);

        // the background color also marks the transparent areas of the image, so opaque
        // pixels of the same color would become transparent as well. With an alpha value
        // just below full opacity it is left over only where nothing was copied.
        if (!$backgroundColor->isTransparent()) {
            $backgroundColor = $backgroundColor->withTransparency(126 / 127);
        }

        if (!$backgroundColor instanceof RgbColor) {
            throw new ModifierException('Failed to convert background color to RGB color space');
        }

        $nativeBackgroundColor = $this->driver()
            ->colorProcessor($image)
            ->export($backgroundColor);

        foreach ($image as $frame) {
            // create new image for color quantization
            $reduced = Cloner::cloneEmpty($frame->native(), background: $backgroundColor);

            // set transparency
            imagecolortransparent($reduced, $nativeBackgroundColor);

            // copy original image (colors are limited automatically in the copy process)
            imagecopy($reduced, $frame->native(), 0, 0, 0, 0, $width, $height);

            // turn the marked areas into fully transparent ones, gd builds with
            // libimagequant ignore any other transparent color
            $reduced = Cloner::clone($reduced);

            // gd library does not support color quantization directly therefore the
            // colors are decrease by transforming the image to a palette version
            imagetruecolortopalette($reduced, true, $this->limit);

            $frame->setNative($reduced);
        }

        return $image;
    }
}
