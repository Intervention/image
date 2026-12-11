<?php

declare(strict_types=1);

namespace Intervention\Image\Tests\Unit\Colors\Oklch;

use PHPUnit\Framework\Attributes\CoversClass;
use Intervention\Image\Colors\Oklch\Channels\Lightness;
use Intervention\Image\Colors\Oklch\Channels\Hue;
use Intervention\Image\Colors\Oklch\Channels\Chroma;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Tests\BaseTestCase;

#[CoversClass(Lightness::class)]
#[CoversClass(Hue::class)]
#[CoversClass(Chroma::class)]
final class ChannelTest extends BaseTestCase
{
    public function testConstructor(): void
    {
        $channel = new Lightness(0);
        $this->assertInstanceOf(Lightness::class, $channel);

        $channel = Lightness::fromNormalized(1);
        $this->assertInstanceOf(Lightness::class, $channel);
    }

    public function testConstructorFailInvalidArgument(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Lightness(300);
    }

    public function testConstructorFailInvalidArgumentNormalized(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lightness::fromNormalized(2);
    }

    public function testToString(): void
    {
        $channel = new Lightness(1);
        $this->assertEquals("1", $channel->toString());
        $this->assertEquals("1", (string) $channel);
    }

    public function testToStringPrecision(): void
    {
        $this->assertEquals('0.6', (new Lightness(.59987080170712))->toString());
        $this->assertEquals('0', (new Chroma(2.2359581629199E-8))->toString());
        $this->assertEquals('0.258', (new Chroma(.25768330773616))->toString());
        $this->assertEquals('89.876', (new Hue(89.875562354755))->toString());
        $this->assertEquals('180', (new Hue(180))->toString());
    }

    public function testValue(): void
    {
        $this->assertEquals(1, (new Lightness(1))->value());
    }

    public function testNormalize(): void
    {
        $channel = new Lightness(1);
        $this->assertEquals(1, $channel->normalized());
        $channel = new Lightness(0);
        $this->assertEquals(0, $channel->normalized());
        $channel = new Lightness(.5);
        $this->assertEquals(.5, $channel->normalized());
    }
}
