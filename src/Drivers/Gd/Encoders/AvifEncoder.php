<?php

declare(strict_types=1);

namespace Intervention\Image\Drivers\Gd\Encoders;

use Intervention\Image\Drivers\Gd\Cloner;
use Intervention\Image\Encoders\AvifEncoder as GenericAvifEncoder;
use Intervention\Image\Exceptions\DriverException;
use Intervention\Image\Exceptions\StreamException;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\SpecializedInterface;

class AvifEncoder extends GenericAvifEncoder implements SpecializedInterface
{
    /**
     * {@inheritdoc}
     *
     * @see EncoderInterface::encode()
     *
     * @throws InvalidArgumentException
     * @throws StreamException
     * @throws DriverException
     */
    public function encode(ImageInterface $image): EncodedImageInterface
    {
        $gd = $image->core()->native();

        // gd is not able to encode indexed images in this format
        if (!imageistruecolor($gd)) {
            $gd = Cloner::clone($gd);
        }

        return $this->createEncodedImage(function ($stream) use ($gd): void {
            imageavif($gd, $stream, $this->quality);
        }, 'image/avif');
    }
}
