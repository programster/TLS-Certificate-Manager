<?php

/*
 * An IP address range in CIDR notation, IPv4 or IPv6, e.g. one of the trusted proxies. A single address is a range of
 * one (a /32 for IPv4, or a /128 for IPv6).
 */

use Darsyn\IP\Exception\InvalidIpAddressException;
use Darsyn\IP\Version\Multi;

final readonly class IpRange
{
    private Multi $m_address;
    private int $m_cidr;


    /**
     * @param Multi $address - an address in the range, usually its first.
     *
     * @param int $cidr - how many of the address's leading bits every address in the range shares: 0 to 32 for an
     * IPv4 address, or 0 to 128 for an IPv6 one.
     *
     * @throws InvalidArgumentException - if the CIDR is out of range for the address's version.
     */
    public function __construct(Multi $address, int $cidr)
    {
        $maxCidr = $address->isVersion4() ? 32 : 128;

        if ($cidr < 0 || $cidr > $maxCidr)
        {
            $range = $address->getProtocolAppropriateAddress() . "/" . $cidr;
            throw new InvalidArgumentException("{$range} isn't a valid range, as its CIDR must be 0 to {$maxCidr}.");
        }

        $this->m_address = $address;
        $this->m_cidr = $cidr;
    }


    /**
     * Create a range from how it's written: an address (e.g. "10.64.0.1") or a CIDR range (e.g. "10.0.0.0/8" or
     * "2001:db8::/32"). Spaces around it are ignored.
     *
     * @throws InvalidArgumentException - if it isn't an address or a CIDR range, saying what was given.
     */
    public static function createFromString(string $range) : self
    {
        $trimmedRange = trim($range);
        $quotedRange = json_encode($trimmedRange, JSON_UNESCAPED_SLASHES);
        $parts = explode("/", $trimmedRange, 2);
        $cidrPart = $parts[1] ?? null;

        try
        {
            $address = Multi::factory($parts[0]);
        }
        catch (InvalidIpAddressException $exception)
        {
            $message = "{$quotedRange} isn't an IP address or a CIDR range.";
            throw new InvalidArgumentException($message, 0, $exception);
        }

        if ($cidrPart === null)
        {
            $cidr = $address->isVersion4() ? 32 : 128;
        }
        elseif (preg_match('/^[0-9]{1,3}$/', $cidrPart) === 1)
        {
            $cidr = (int) $cidrPart;
        }
        else
        {
            throw new InvalidArgumentException("{$quotedRange} has a CIDR that isn't a whole number.");
        }

        return new self($address, $cidr);
    }


    /**
     * Whether an address is in the range, however it's written (e.g. "::ffff:10.64.0.1" is "10.64.0.1").
     */
    public function contains(Multi $address) : bool
    {
        return $this->m_address->inRange($address, $this->m_cidr);
    }


    # Accessors
    public function getAddress() : Multi { return $this->m_address; }
    public function getCidr() : int { return $this->m_cidr; }
}
