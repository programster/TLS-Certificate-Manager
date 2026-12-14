<?php

/*
 * A readonly collection of certificate bundles, as the lists in the web interface show them.
 */

use Programster\Collections\AbstractReadonlyCollection;

/**
 * @extends AbstractReadonlyCollection<BundleOverview>
 */
final readonly class BundleOverviewCollection extends AbstractReadonlyCollection
{
    public function __construct(BundleOverview ...$overviews)
    {
        parent::__construct(...$overviews);
    }
}
