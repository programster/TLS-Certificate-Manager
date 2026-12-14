<?php

/*
 * Every certificate bundle, with a button to add one.
 */

use Programster\AbstractView\AbstractView;

final class ViewCertificatesPage extends AbstractView
{
    private readonly BundleOverviewCollection $m_overviews;
    private readonly int $m_now;


    /**
     * @param BundleOverviewCollection $overviews - every bundle, by name.
     * @param int $now - the time to judge their expiry by.
     */
    public function __construct(BundleOverviewCollection $overviews, int $now)
    {
        $this->m_overviews = $overviews;
        $this->m_now = $now;
    }


    protected function renderContent() : void
    {
        $section = SiteSection::CERTIFICATES;
        $addButton = new ViewLinkButtonPartial("/certificates/new", "Add a certificate bundle");
?>
<?= new ViewPageHeaderPartial($section->getLabel(), $section->getDescription(), $addButton); ?>
<?php if (count($this->m_overviews) === 0) { ?>
    <p class="muted">There are no certificate bundles yet.</p>
<?php } else { ?>
    <?= new ViewBundleTablePartial($this->m_overviews, $this->m_now); ?>
    <script type="module" src="/js/CertificatesPage.js"></script>
<?php } ?>
<?php
    }
}
