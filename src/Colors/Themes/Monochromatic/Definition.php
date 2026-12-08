<?php

declare(strict_types=1);

namespace Intervention\Image\Colors\Themes\Monochromatic;

use Intervention\Image\Analyzers\DominantPaletteAnalyzer;
use Intervention\Image\Colors\Hsl\Color as HslColor;
use Intervention\Image\Colors\Hsl\Colorspace as Hsl;
use Intervention\Image\Exceptions\ColorException;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Interfaces\ColorInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\PaletteInterface;
use Intervention\Image\Interfaces\ThemeDefinitionInterface;
use Intervention\Image\Interfaces\ThemeInterface;
use Intervention\Image\Traits\CanHashColor;

class Definition implements ThemeDefinitionInterface
{
    use CanHashColor;

    /**
     * Brightness adjustments for lightness/darkness variations.
     */
    private const int DARK_BRIGHTNESS = -25;
    private const int DARKER_BRIGHTNESS = -50;
    private const int LIGHT_BRIGHTNESS = 25;
    private const int LIGHTER_BRIGHTNESS = 50;

    /**
     * Adjustments for accent swatch generation.
     */
    private const int ACCENT_SATURATION = 50;
    private const int ACCENT_BRIGHTNESS = 15;
    private const int ACCENT_GRAYSCALE_BRIGHTNESS = 35;
    private const float HIGH_SATURATION_THRESHOLD = 0.9;

    /**
     * HSL thresholds for selecting a chromatic base color.
     */
    private const float MIN_BASE_SATURATION = 0.15;
    private const float MIN_BASE_LIGHTNESS = 0.1;
    private const float MAX_BASE_LIGHTNESS = 0.9;

    /**
     * Scoring weights for base color selection.
     */
    private const float WEIGHT_POPULATION = 4.0;
    private const float WEIGHT_SATURATION = 2.0;
    private const float WEIGHT_LIGHTNESS = 1.0;

    /**
     * {@inheritdoc}
     *
     * @see ThemeDefinitionInterface::collectColors()
     *
     * @throws InvalidArgumentException
     */
    public function collectColors(ImageInterface $image): PaletteInterface
    {
        return $image->analyze(new DominantPaletteAnalyzer(8));
    }

    /**
     * {@inheritdoc}
     *
     * @see ThemeDefinitionInterface::themeColors()
     *
     * @throws ColorException
     */
    public function themeColors(PaletteInterface $palette): ThemeInterface
    {
        $base = $this->findBaseColor($palette);
        if ($base === null) {
            return new Theme();
        }

        return new Theme(
            base: $base,
            dark: $base->withBrightness(self::DARK_BRIGHTNESS),
            darker: $base->withBrightness(self::DARKER_BRIGHTNESS),
            light: $base->withBrightness(self::LIGHT_BRIGHTNESS),
            lighter: $base->withBrightness(self::LIGHTER_BRIGHTNESS),
            accent: $this->createAccentColor($base),
        );
    }

    /**
     * Find the single dominant base color from the palette.
     *
     * Prefers chromatic mid-tone colors weighted by population, and falls back
     * to the most populous color when the palette is grayscale or extreme.
     *
     * @throws ColorException
     */
    private function findBaseColor(PaletteInterface $palette): ?ColorInterface
    {
        $totalPopulation = $palette->totalCount();
        if ($totalPopulation === 0) {
            return null;
        }

        $bestChromatic = null;
        $bestChromaticScore = null;
        $bestChromaticHash = null;

        $bestFallback = null;
        $bestFallbackScore = null;
        $bestFallbackHash = null;

        foreach ($palette as $color) {
            $hslColor = $this->toHslColor($color);
            $population = $palette->colorCount($color);
            $populationRatio = $population / $totalPopulation;

            if ($this->isChromaticCandidate($hslColor)) {
                $score = $this->calculateBaseScore($hslColor, $populationRatio);
                if ($this->isBetterColor($color, $score, $bestChromaticScore, $bestChromaticHash)) {
                    $bestChromaticScore = $score;
                    $bestChromatic = $color;
                    $bestChromaticHash = $this->hashColor($color);
                }
            }

            if ($this->isBetterColor($color, $populationRatio, $bestFallbackScore, $bestFallbackHash)) {
                $bestFallbackScore = $populationRatio;
                $bestFallback = $color;
                $bestFallbackHash = $this->hashColor($color);
            }
        }

        return $bestChromatic ?? $bestFallback;
    }

    /**
     * Create a vibrant accent variation of the base color.
     *
     * @throws ColorException
     */
    private function createAccentColor(ColorInterface $base): ColorInterface
    {
        $hsl = $this->toHslColor($base);
        $lightness = $hsl->luminance()->normalized();

        if ($hsl->isGrayscale()) {
            return $base->withBrightness(
                $lightness < 0.5 ? self::ACCENT_GRAYSCALE_BRIGHTNESS : -self::ACCENT_GRAYSCALE_BRIGHTNESS,
            );
        }

        $accent = $base->withSaturation(self::ACCENT_SATURATION);
        $saturation = $hsl->saturation()->normalized();

        if ($saturation >= self::HIGH_SATURATION_THRESHOLD || $lightness < 0.2 || $lightness > 0.8) {
            $accent = $accent->withBrightness(
                $lightness <= 0.5 ? self::ACCENT_BRIGHTNESS : -self::ACCENT_BRIGHTNESS,
            );
        }

        return $accent;
    }

    /**
     * Convert color to HSL colorspace for evaluation.
     *
     * @throws ColorException
     */
    private function toHslColor(ColorInterface $color): HslColor
    {
        $hslColor = $color->toColorspace(Hsl::class);
        if (!$hslColor instanceof HslColor) {
            throw new ColorException('Unable to find base color, failed to transform color space for comparison');
        }

        return $hslColor;
    }

    /**
     * Check if color is chromatic enough to prefer as the dominant base color.
     */
    private function isChromaticCandidate(HslColor $color): bool
    {
        $saturation = $color->saturation()->normalized();
        $lightness = $color->luminance()->normalized();

        return $saturation >= self::MIN_BASE_SATURATION
            && $lightness >= self::MIN_BASE_LIGHTNESS
            && $lightness <= self::MAX_BASE_LIGHTNESS;
    }

    /**
     * Calculate score for a chromatic base color candidate.
     */
    private function calculateBaseScore(HslColor $color, float $populationRatio): float
    {
        $saturation = $color->saturation()->normalized();
        $lightness = $color->luminance()->normalized();
        $lightnessScore = 1.0 - abs($lightness - 0.5) * 2.0;

        return (
            ($populationRatio * self::WEIGHT_POPULATION) +
            ($saturation * self::WEIGHT_SATURATION) +
            ($lightnessScore * self::WEIGHT_LIGHTNESS)
        );
    }

    /**
     * Determine if given color is better than current best score.
     */
    private function isBetterColor(
        ColorInterface $candidateColor,
        float $candidateScore,
        ?float $currentBestScore,
        ?string $currentBestHash,
    ): bool {
        if ($currentBestScore === null) {
            return true;
        }

        if ($candidateScore > $currentBestScore) {
            return true;
        }

        if ($candidateScore === $currentBestScore) {
            return $this->hashColor($candidateColor) < $currentBestHash;
        }

        return false;
    }
}
