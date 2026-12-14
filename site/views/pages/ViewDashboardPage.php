<?php

/*
 * The dashboard: how many certificate bundles and auth tokens there are, and the bundles that need looking at, such as
 * ones about to expire, which have probably failed to renew.
 */

use Programster\AbstractView\AbstractView;

final class ViewDashboardPage extends AbstractView
{
    private readonly BundleOverviewCollection $m_overviews;
    private readonly int $m_numTokens;
    private readonly int $m_now;


    /**
     * @param BundleOverviewCollection $overviews - every bundle.
     * @param int $numTokens - how many auth tokens there are, in the database.
     * @param int $now - the time to judge the bundles' expiry by.
     */
    public function __construct(BundleOverviewCollection $overviews, int $numTokens, int $now)
    {
        $this->m_overviews = $overviews;
        $this->m_numTokens = $numTokens;
        $this->m_now = $now;
    }


    protected function renderContent() : void
    {
        $needingAttention = [];

        foreach ($this->m_overviews as $overview)
        {
            if ($overview->needsAttention($this->m_now))
            {
                $needingAttention[] = $overview;
            }
        }

        $statistics = [
            "Certificate bundles" => count($this->m_overviews),
            "Needing attention" => count($needingAttention),
            "Auth tokens" => $this->m_numTokens,
        ];
?>
<?= new ViewPageHeaderPartial(SiteSection::DASHBOARD->getLabel(), SiteSection::DASHBOARD->getDescription()); ?>
<div class="stats">
    <?php foreach ($statistics as $label => $value) { ?>
        <div class="panel">
            <div class="panel-body">
                <div class="muted small"><?= htmlspecialchars($label); ?></div>
                <div class="stat-value"><?= $value; ?></div>
            </div>
        </div>
    <?php } ?>
</div>
<section class="section">
    <h2 class="section-title">Needing attention</h2>
    <?php if (count($needingAttention) === 0) { ?>
        <div class="alert alert-success"><p>Every certificate bundle is valid, and isn't due to expire soon.</p></div>
    <?php } else { ?>
        <?= new ViewBundleTablePartial(new BundleOverviewCollection(...$needingAttention), $this->m_now); ?>
        <script type="module" src="/js/DashboardPage.js"></script>
    <?php } ?>
</section>
<?php
    }
}
