<?php

/*
 * A table of certificate bundles: each one's name (linking to its page), the names its certificate is for, when it
 * expires, and how many tokens can use it.
 */

use Programster\AbstractView\AbstractView;

final class ViewBundleTablePartial extends AbstractView
{
    private readonly BundleOverviewCollection $m_overviews;
    private readonly int $m_now;


    /**
     * @param BundleOverviewCollection $overviews - the bundles, in the order to show them.
     * @param int $now - the time to judge their expiry by.
     */
    public function __construct(BundleOverviewCollection $overviews, int $now)
    {
        $this->m_overviews = $overviews;
        $this->m_now = $now;
    }


    protected function renderContent() : void
    {
?>
<div class="table-wrap">
    <table class="table table-hover" data-sortable>
        <thead>
            <tr>
                <th data-sort="text">Name</th>
                <th data-sort="text">For</th>
                <th data-sort="number">Expires</th>
                <th data-sort="text">Status</th>
                <th data-sort="number">Tokens</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->m_overviews as $overview) { ?>
                <?php $bundle = $overview->getBundle(); ?>
                <tr>
                    <td>
                        <a href="/certificates/<?= htmlspecialchars((string) $bundle->getId()); ?>">
                            <?= htmlspecialchars($bundle->getName()); ?>
                        </a>
                    </td>
                    <?php if ($overview->isReadable()) { ?>
                        <?php
                        $details = $overview->getDetails();
                        $numProblems = count($details->getProblems($this->m_now));
                        $names = implode(", ", $details->getSubjectAltNames());
                        $validTo = $details->getValidTo();
                        $expiresAt = htmlspecialchars(TimeDisplay::format($validTo));
                        ?>
                        <td class="break-words"><?= htmlspecialchars($names); ?></td>
                        <td class="nowrap" title="<?= $expiresAt; ?>" data-sort-value="<?= $validTo; ?>">
                            <?= htmlspecialchars(TimeDisplay::describeUntil($details->getValidTo())); ?>
                        </td>
                        <td>
                            <?= new ViewExpiryBadgePartial($details->getExpiryStatus($this->m_now)); ?>
                            <?php if ($numProblems > 0) { ?>
                                <span class="badge tone-warning">
                                    <?= $numProblems; ?> problem<?= ($numProblems === 1) ? "" : "s"; ?>
                                </span>
                            <?php } ?>
                        </td>
                    <?php } else { ?>
                        <?php # Unreadable bundles have no names or expiry to sort by, so they go last. ?>
                        <td colspan="2" class="muted" data-sort-value="">
                            <?= htmlspecialchars($overview->getReadError()); ?>
                        </td>
                        <td><span class="badge tone-danger">Unreadable</span></td>
                    <?php } ?>
                    <td><?= $overview->getNumTokens(); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<?php
    }
}
