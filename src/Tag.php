<?php

namespace Salla\ZATCA;

use InvalidArgumentException;

class Tag
{
    /**
     * The ZATCA TLV length is a single unsigned byte, so a value can be at most 255 bytes.
     */
    const MAX_VALUE_LENGTH = 255;

    protected $tag;

    protected $value;

    public function __construct($tag, $value)
    {
        $this->tag = $tag;
        $this->value = $value;
    }

    /**
     * @return int
     */
    public function getTag()
    {
        return $this->tag;
    }

    /**
     * @return string
     */
    public function getValue()
    {
        return $this->value;
    }

    /**
     * its important to get the number of bytes of a string instated of number of characters
     *
     * @return int
     */
    public function getLength()
    {
        return strlen((string) $this->getValue());
    }

    /**
     * @return string Returns a string representing the encoded TLV data structure.
     *
     * @throws InvalidArgumentException If the value does not fit in the single length byte ZATCA defines.
     */
    public function __toString()
    {
        $value = (string) $this->getValue();
        $length = $this->getLength();

        if ($length > self::MAX_VALUE_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'Tag %s value is %d bytes, but the ZATCA TLV length is a single byte (maximum %d bytes).',
                $this->getTag(),
                $length,
                self::MAX_VALUE_LENGTH
            ));
        }

        return $this->toHex($this->getTag()).$this->toHex($length).($value);
    }

    /**
     * To convert the string value to hex.
     *
     * @param $value
     *
     * @return false|string
     */
    protected function toHex($value)
    {
        return pack("H*", sprintf("%02X", $value));
    }
}
