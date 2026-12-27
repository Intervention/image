<?php

declare(strict_types=1);

namespace Intervention\Image\Encoders;

use Intervention\Image\Drivers\SpecializableEncoder;

class PngEncoder extends SpecializableEncoder
{
    /**
     * Create new encoder object.
     *
     * @param null|bool $strip Strip EXIF metadata
     * @param bool $alpha Encode with alpha channel; set to false to discard transparency and write a smaller RGB PNG
     */
    public function __construct(
        public bool $interlaced = false,
        public bool $indexed = false,
        public ?bool $strip = null,
        public bool $alpha = true,
    ) {
        //
    }
}
