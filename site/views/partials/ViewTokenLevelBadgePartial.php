<?php

/*
 * An auth token's level, as a coloured badge, e.g. "Admin" in red, as it can do anything.
 */

use Programster\AbstractView\AbstractView;

final class ViewTokenLevelBadgePartial extends AbstractView
{
    private readonly AuthTokenLevel $m_level;


    public function __construct(AuthTokenLevel $level)
    {
        $this->m_level = $level;
    }


    protected function renderContent() : void
    {
        $tone = match ($this->m_level) {
            AuthTokenLevel::NORMAL => "neutral",
            AuthTokenLevel::CERTIFICATE_CREATOR => "info",
            AuthTokenLevel::FULL_READ => "warning",
            AuthTokenLevel::ADMIN => "danger",
        };
?>
<span class="badge tone-<?= $tone; ?>"><?= htmlspecialchars($this->m_level->getLabel()); ?></span>
<?php
    }
}
