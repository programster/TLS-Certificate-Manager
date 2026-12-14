<?php

/*
 * A readonly collection of auth tokens, as the list of tokens shows them.
 */

use Programster\Collections\AbstractReadonlyCollection;

/**
 * @extends AbstractReadonlyCollection<TokenOverview>
 */
final readonly class TokenOverviewCollection extends AbstractReadonlyCollection
{
    public function __construct(TokenOverview ...$overviews)
    {
        parent::__construct(...$overviews);
    }
}
