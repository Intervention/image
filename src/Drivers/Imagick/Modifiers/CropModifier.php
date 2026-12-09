<?php

declare(strict_types=1);

namespace Intervention\Image\Drivers\Imagick\Modifiers;

use Imagick;
use ImagickException;
use ImagickPixel;
use ImagickPixelException;
use Intervention\Image\Colors\Cmyk\Colorspace as Cmyk;
use Intervention\Image\Colors\Hsl\Colorspace as Hsl;
use Intervention\Image\Colors\Hsv\Colorspace as Hsv;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Exceptions\ModifierException;
use Intervention\Image\Exceptions\StateException;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\SpecializedInterface;
use Intervention\Image\Modifiers\CropModifier as GenericCropModifier;

class CropModifier extends GenericCropModifier implements SpecializedInterface
{
    /**
     * @throws InvalidArgumentException
     * @throws ModifierException
     * @throws StateException
     */
    public function apply(ImageInterface $image): ImageInterface
    {
        // decode background color
        $background = $this->driver()->colorProcessor($image)->export(
            $this->backgroundColor(),
        );

        try {
            // create empty container imagick to rebuild core
            $imagick = new Imagick();
        } catch (ImagickException $e) {
            throw new ModifierException(
                'Failed to apply ' . self::class . ', unable to create new imagick instance',
                previous: $e,
            );
        }

        // define position of the image on the new canvas
        $crop = $this->crop($image);
        $position = [
            ($crop->pivot()->x() + $this->x) * -1,
            ($crop->pivot()->y() + $this->y) * -1,
        ];

        foreach ($image as $frame) {
            // create new frame canvas with modifiers background
            try {
                $canvas = new Imagick();
                $canvas->newImage($crop->width(), $crop->height(), $background, 'png');
                $resolution = $frame->native()->getImageResolution();
                $canvas->setImageResolution($resolution['x'], $resolution['y']);
                $canvas->setImageUnits($frame->native()->getImageUnits());
                $canvas->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET); // or ALPHACHANNEL_ACTIVATE?
                $canvas->setImageColorspace(match ($image->colorspace()::class) {
                    Cmyk::class => Imagick::COLORSPACE_CMYK,
                    Hsv::class => Imagick::COLORSPACE_HSB,
                    Hsl::class => Imagick::COLORSPACE_HSL,
                    default => Imagick::COLORSPACE_SRGB,
                });
            } catch (ImagickException $e) {
                throw new ModifierException(
                    'Failed to apply ' . self::class . ', unable to create new frame canvas',
                    previous: $e,
                );
            }

            // set animation details
            if ($image->isAnimated()) {
                try {
                    $canvas->setImageDelay($frame->native()->getImageDelay());
                    $canvas->setImageIterations($frame->native()->getImageIterations());
                    $canvas->setImageDispose($frame->native()->getImageDispose());
                } catch (ImagickException $e) {
                    throw new ModifierException(
                        'Failed to apply ' . self::class . ', unable to set animation details',
                        previous: $e,
                    );
                }
            }

            // make the rectangular position of the original image transparent
            // so that we can later place the original on top. this preserves
            // the transparency of the original and shows the background color
            // of the modifier in the other areas. if the original image has no
            // transparent area the rectangular transparency will be covered by
            // the original.
            try {
                $clearer = new Imagick();
                $clearer->newImage(
                    $frame->native()->getImageWidth(),
                    $frame->native()->getImageHeight(),
                    new ImagickPixel('black'),
                );
                $canvas->compositeImage($clearer, Imagick::COMPOSITE_DSTOUT, ...$position);
                $clearer->clear();

                // place original frame content onto prepared frame canvas
                $canvas->compositeImage($frame->native(), Imagick::COMPOSITE_DEFAULT, ...$position);

                $profile = $frame->native()->getImageProfiles('icc')['icc'] ?? null;
                if ($profile !== null) {
                    try {
                        $canvas->profileImage('icc', $profile);
                    } catch (ImagickException) {
                        // Keep the crop usable if Imagick rejects the source profile.
                        $canvas->profileImage('icc', null);
                    }
                }

                // add newly built frame to container imagick
                $imagick->addImage($canvas);
                $canvas->clear();
            } catch (ImagickException | ImagickPixelException $e) {
                throw new ModifierException(
                    'Failed to apply ' . self::class . ', unable to clear transparent areas',
                    previous: $e,
                );
            }
        }

        // replace imagick in the original image
        $image->core()->setNative($imagick);

        return $image;
    }
}
