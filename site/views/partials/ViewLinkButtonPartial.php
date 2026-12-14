<?php

/*
 * A link that looks like a button, e.g. "Add a certificate bundle" in a page's header.
 */

use Programster\AbstractView\AbstractView;

final class ViewLinkButtonPartial extends AbstractView
{
    private readonly string $m_href;
    private readonly string $m_label;


    public function __construct(string $href, string $label)
    {
        $this->m_href = $href;
        $this->m_label = $label;
    }


    protected function renderContent() : void
    {
?>
<a class="btn btn-primary" href="<?= htmlspecialchars($this->m_href); ?>"><?= htmlspecialchars($this->m_label); ?></a>
<?php
    }
}
