<?php

declare(strict_types=1);

namespace Intervention\Image\Drivers\Imagick\Modifiers;

use Imagick;
use ImagickException;
use Intervention\Image\Collection;
use Intervention\Image\Exceptions\ModifierException;
use Intervention\Image\Interfaces\FrameInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ModifierInterface;
use Intervention\Image\Interfaces\SpecializedInterface;

class StripMetaModifier implements ModifierInterface, SpecializedInterface
{
    /**
     * Profiles to be re-applied after the stripping process.
     */
    private const array PRESERVED_PROFILE_NAMES = ['icc', 'hdrgm'];

    /**
     * Property prefixes to be preserved.
     */
    private const array PRESERVED_PROPERTY_PREFIXES = ['png:', 'jpeg:', 'hdrgm:'];

    /**
     * Longest property name looked up in the "%[*]" format. It is the longest
     * keyword the png specification allows for a text chunk, which is where
     * properties starting with "[" come from.
     */
    private const int MAX_LISTED_PROPERTY_NAME_LENGTH = 79;

    /**
     * {@inheritdoc}
     *
     * @see Intervention\Image\Interfaces\ModifierInterface::apply()
     *
     * @throws ModifierException
     */
    public function apply(ImageInterface $image): ImageInterface
    {
        foreach ($image as $frame) {
            $profiles = $this->collectPreservedProfiles($frame);
            $this->stripFrameAndPurgeProperties($frame);
            $this->restorePreservedProfiles($frame, $profiles);
        }

        $image->setExif(new Collection());

        return $image;
    }

    /**
     * Return array of frame profiles to be re-applied after the stripping process.
     *
     * @throws ModifierException
     * @return array<mixed>
     */
    private function collectPreservedProfiles(FrameInterface $frame): array
    {
        $imagick = $frame->native();
        $profiles = [];

        foreach (self::PRESERVED_PROFILE_NAMES as $key) {
            try {
                $result = $imagick->getImageProfiles($key);
                if (array_key_exists($key, $result)) {
                    $profiles[$key] = $result[$key];
                }
            } catch (ImagickException $e) {
                throw new ModifierException(
                    'Failed to apply ' . self::class . ', unable to preserve ' . $key . ' profiles',
                    previous: $e,
                );
            }
        }


        return $profiles;
    }

    /**
     * Strip meta data from frame.
     *
     * stripImage() leaves the meta data in the property cache and
     * instead sets a "png:exclude-chunk" artifact to keep the png
     * encoder from writing it back. That artifact also discards the
     * icc profile, because the png encoder skips every profile as
     * soon as the text chunks are excluded. We clear the property
     * cache and drop the artifact instead, so that the meta data is
     * really gone for every encoder and the icc profile can be
     * restored. If a property cannot be cleared, the artifact stays.
     * The png encoder then writes none of the chunks it lists, the
     * icc profile and the resolution among them, and not that
     * property either.
     *
     * @throws ModifierException
     */
    private function stripFrameAndPurgeProperties(FrameInterface $frame): void
    {
        $imagick = $frame->native();

        try {
            $result = $imagick->stripImage();
            if ($result === false) {
                throw new ModifierException(
                    'Failed to apply ' . self::class . ', unable to strip meta data',
                );
            }
        } catch (ImagickException $e) {
            throw new ModifierException(
                'Failed to apply ' . self::class . ', unable to strip meta data',
                previous: $e,
            );
        }

        try {
            if ($this->purgeMetadataProperties($imagick)) {
                $this->removeArtifactIfPresent($imagick, 'png:exclude-chunk');
            }
        } catch (ImagickException $e) {
            throw new ModifierException(
                'Failed to apply ' . self::class . ', unable to clear image properties',
                previous: $e,
            );
        }
    }

    /**
     * Re-apply given profiles to the frame.
     *
     * @param array<mixed> $profiles
     * @throws ModifierException
     */
    private function restorePreservedProfiles(FrameInterface $frame, array $profiles): void
    {
        $imagick = $frame->native();

        foreach ($profiles as $key => $profile) {
            try {
                $result = $imagick->profileImage($key, $profile);
                if ($result === false) {
                    throw new ModifierException(
                        'Failed to apply ' . self::class . ', unable to re-apply ' . $key . ' profile',
                    );
                }
            } catch (ImagickException $e) {
                throw new ModifierException(
                    'Failed to apply ' . self::class . ', unable to re-apply ' . $key . ' profile',
                    previous: $e,
                );
            }
        }
    }

    /**
     * Remove all meta data properties of the given image and return whether
     * every one of them could be removed.
     *
     * @throws ImagickException
     */
    private function purgeMetadataProperties(Imagick $imagick): bool
    {
        foreach ($this->propertyNames($imagick) as $property) {
            $this->deletePropertyUnlessPreserved($imagick, $property);
        }

        // getImageProperties() silently skips every property whose name starts
        // with "[", which a png text chunk is able to produce. The png encoder
        // does not skip them, so the ones that are left are read again through
        // the "%[*]" format. That format builds a string of every property and
        // its value, which is why it only runs once the properties above are
        // gone and there is almost never anything left to report.
        $listing = (string) $imagick->identifyFormat('%[*]');
        $length = strlen($listing);
        $offset = 0;

        // The format lists the properties sorted by name, ignoring case, so the
        // ones starting with "[" come before the preserved ones that are left.
        // The walk stops at the first entry that does not start with "[" and
        // never looks up a preserved property. A line starting with "[" after
        // that point is not resolved either way, whether it is a property or a
        // preserved value that reads like one.
        while ($offset < $length && $listing[$offset] === '[') {
            $next = $this->purgeListingEntry($imagick, $listing, $offset);

            if ($next === null) {
                return false;
            }

            $offset = $next;
        }

        return strpos($listing, "\n[", $offset) === false;
    }

    /**
     * Delete given image artifact if it exists.
     *
     * @throws ImagickException
     */
    private function removeArtifactIfPresent(Imagick $imagick, string $artifact): void
    {
        // @phpstan-ignore notIdentical.alwaysTrue
        if ($imagick->getImageArtifact($artifact) !== null) {
            $imagick->deleteImageArtifact($artifact);
        }
    }

    /**
     * Return property names visible through getImageProperties().
     *
     * @throws ImagickException
     * @return array<string>
     */
    private function propertyNames(Imagick $imagick): array
    {
        return $imagick->getImageProperties('*', false);
    }

    /**
     * Delete image property unless it is an encoder hint that must survive
     * metadata stripping.
     *
     * @throws ImagickException
     */
    private function deletePropertyUnlessPreserved(Imagick $imagick, string $property): void
    {
        if ($this->isPreservedProperty($property)) {
            return;
        }

        $imagick->deleteImageProperty($property);
    }

    /**
     * Determine if given property should be preserved.
     */
    private function isPreservedProperty(string $property): bool
    {
        foreach (self::PRESERVED_PROPERTY_PREFIXES as $prefix) {
            if (str_starts_with($property, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Delete the property of the "%[*]" entry at the given offset, whose name
     * starts with "[", and return the offset of the next entry. Return null if
     * the entry cannot be resolved to a property.
     *
     * An entry is "name=value\n", where the name may contain "=" and the value
     * may contain "=" and "\n". The separator is searched from the left and no
     * further than the longest name, then the value is skipped as a whole. A
     * shorter name found on the way would be a property listed and deleted
     * before this entry, so the first one found is the name of this entry. The
     * work depends on the length of the name only, never on the value.
     *
     * @throws ImagickException
     */
    private function purgeListingEntry(Imagick $imagick, string $listing, int $offset): ?int
    {
        for (
            $separator = strpos($listing, '=', $offset + 1);
            $separator !== false && $separator - $offset <= self::MAX_LISTED_PROPERTY_NAME_LENGTH;
            $separator = strpos($listing, '=', $separator + 1)
        ) {
            $property = substr($listing, $offset, $separator - $offset);
            $value = $imagick->getImageProperty($property);

            // @phpstan-ignore identical.alwaysFalse
            if ($value === false) {
                continue;
            }

            if (substr($listing, $separator + 1, strlen($value) + 1) === $value . "\n") {
                $imagick->deleteImageProperty($property);

                return $separator + 1 + strlen($value) + 1;
            }
        }

        return null;
    }
}
