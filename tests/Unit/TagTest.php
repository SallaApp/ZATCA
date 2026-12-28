<?php


namespace Salla\ZATCA\Test\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Salla\ZATCA\Tag;

class TagTest extends \PHPUnit\Framework\TestCase
{
    #[Test]
    public function shouldEncodeTheLengthInASingleByteAtTheMaximumSize()
    {
        $tlv = (string) new Tag(1, str_repeat('a', Tag::MAX_VALUE_LENGTH));

        $this->assertSame("\x01\xFF".str_repeat('a', Tag::MAX_VALUE_LENGTH), $tlv);
    }

    #[Test]
    public function shouldRejectAValueLongerThanTheLengthByteCanHold()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('256 bytes');

        (string) new Tag(1, str_repeat('a', 256));
    }

    #[Test]
    public function shouldRejectALongArabicValueInsteadOfWritingAMalformedLength()
    {
        $this->expectException(InvalidArgumentException::class);

        (string) new Tag(1, str_repeat('س', 128));
    }

    #[Test]
    public function shouldKeepTheSingleByteLengthForAnArabicValueAboveOneHundredTwentySevenBytes()
    {
        $name = 'مؤسسة التقنية المتقدمة للتجارة والمقاولات العامة بالمنطقة الوسطى المحدودة';

        $this->assertSame(138, strlen($name));
        $this->assertSame("\x01\x8A".$name, (string) new Tag(1, $name));
    }

    #[Test]
    public function shouldMeasureTheSameValueThatGetsWritten()
    {
        $tag = new class(1, 'short') extends Tag {
            public function getValue()
            {
                return str_repeat('b', 200);
            }
        };

        $this->assertSame(200, $tag->getLength());
        $this->assertSame("\x01\xC8".str_repeat('b', 200), (string) $tag);
    }
}
