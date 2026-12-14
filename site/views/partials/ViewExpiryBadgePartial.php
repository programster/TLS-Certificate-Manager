<?php

/*
 * How close a certificate is to expiring, as a coloured badge, e.g. "Expired" in red.
 */

use Programster\AbstractView\AbstractView;

final class ViewExpiryBadgePartial extends AbstractView
{
    private readonly ExpiryStatusEnum $m_status;


    public function __construct(ExpiryStatusEnum $status)
    {
        $this->m_status = $status;
    }


    protected function renderContent() : void
    {
?>
<span class="badge tone-<?= $this->m_status->getTone(); ?>"><?= htmlspecialchars($this->m_status->getLabel()); ?></span>
<?php
    }
}
