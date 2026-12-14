<?php

/*
 * A readonly collection of the messages to show at the top of a page.
 */

use Programster\Collections\AbstractReadonlyCollection;

/**
 * @extends AbstractReadonlyCollection<FlashMessage>
 */
final readonly class FlashMessageCollection extends AbstractReadonlyCollection
{
    public function __construct(FlashMessage ...$messages)
    {
        parent::__construct(...$messages);
    }
}
