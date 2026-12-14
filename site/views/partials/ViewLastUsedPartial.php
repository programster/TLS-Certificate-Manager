<?php

/*
 * When an auth token was last used, e.g. "3 days ago", with the exact time on hover, or "Never".
 */

use Programster\AbstractView\AbstractView;

final class ViewLastUsedPartial extends AbstractView
{
    private readonly AuthTokenRecord $m_token;


    public function __construct(AuthTokenRecord $token)
    {
        $this->m_token = $token;
    }


    protected function renderContent() : void
    {
        $lastUsedAt = $this->m_token->getLastUsedAt();
?>
<?php if ($lastUsedAt === null) { ?>
    <span class="muted">Never</span>
<?php } else { ?>
    <span class="nowrap" title="<?= htmlspecialchars(TimeDisplay::format($lastUsedAt)); ?>">
        <?= htmlspecialchars(TimeDisplay::describeAgo($lastUsedAt)); ?>
    </span>
<?php } ?>
<?php
    }
}
