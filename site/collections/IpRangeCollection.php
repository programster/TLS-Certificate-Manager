<?php

/*
 * A readonly collection of IP address ranges, e.g. the trusted proxies.
 */

use Darsyn\IP\Version\Multi;
use Programster\Collections\AbstractReadonlyCollection;

/**
 * @extends AbstractReadonlyCollection<IpRange>
 */
final readonly class IpRangeCollection extends AbstractReadonlyCollection
{
    public function __construct(IpRange ...$ranges)
    {
        parent::__construct(...$ranges);
    }


    /**
     * Whether an address is in any of the ranges.
     */
    public function containsAddress(Multi $address) : bool
    {
        $isFound = false;

        foreach ($this as $range)
        {
            $isFound = ($isFound || $range->contains($address));
        }

        return $isFound;
    }
}
