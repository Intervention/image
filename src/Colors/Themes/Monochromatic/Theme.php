<?php

declare(strict_types=1);

namespace Intervention\Image\Colors\Themes\Monochromatic;

use Intervention\Image\Colors\Themes\AbstractTheme;
use Intervention\Image\Interfaces\ColorInterface;

class Theme extends AbstractTheme
{
    /**
     * Create new instance.
     */
    public function __construct(
        public ?ColorInterface $base = null,
        public ?ColorInterface $dark = null,
        public ?ColorInterface $darker = null,
        public ?ColorInterface $light = null,
        public ?ColorInterface $lighter = null,
        public ?ColorInterface $accent = null,
    ) {
        //
    }
}
