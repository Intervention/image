<?php

declare(strict_types=1);

namespace Intervention\Image\Colors;

use Intervention\Image\Exceptions\InvalidArgumentException;

abstract class FloatColorChannel extends AbstractColorChannel
{
    /**
     * Number of decimal places used for the string output of the channel value.
     */
    public const int STRING_PRECISION = 3;

    /**
     * @throws InvalidArgumentException
     */
    final public function __construct(float $value)
    {
        $this->value = (float) $this->validValueOrFail($value);
    }

    /**
     * {@inheritdoc}
     *
     * @see ColorChannelInterface::fromNormalized()
     *
     * @throws InvalidArgumentException
     */
    public static function fromNormalized(float $normalized): self
    {
        if ($normalized < 0 || $normalized > 1) {
            throw new InvalidArgumentException(
                'Normalized color channel value must be between 0 to 1',
            );
        }

        return new static(static::min() + $normalized * (static::max() - static::min()));
    }

    /**
     * {@inheritdoc}
     *
     * @see ColorChannelInterface::value()
     */
    public function value(): float
    {
        return (float) $this->value;
    }

    /**
     * {@inheritdoc}
     *
     * Values are rounded to a fixed number of decimal places and are never
     * formatted in exponent notation. Trailing zeros are removed.
     *
     * @see ColorChannelInterface::toString()
     */
    public function toString(): string
    {
        $formatted = rtrim(rtrim(number_format($this->value(), static::STRING_PRECISION, '.', ''), '0'), '.');

        // avoid negative zero for values that round to zero
        return $formatted === '-0' ? '0' : $formatted;
    }
}
