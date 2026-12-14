<?php

/*
 * Every auth token: its name, level, what it's for, how many certificate bundles it can use, and when it was created
 * and last used, each with a button to revoke it. A token's secret is never shown, as only its hash is kept.
 */

use Programster\AbstractView\AbstractView;

final class ViewTokensPage extends AbstractView
{
    private readonly TokenOverviewCollection $m_overviews;


    /**
     * @param TokenOverviewCollection $overviews - every token, by name.
     */
    public function __construct(TokenOverviewCollection $overviews)
    {
        $this->m_overviews = $overviews;
    }


    protected function renderContent() : void
    {
        $section = SiteSection::TOKENS;
        $createButton = new ViewLinkButtonPartial("/tokens/new", "Create an auth token");
?>
<?= new ViewPageHeaderPartial($section->getLabel(), $section->getDescription(), $createButton); ?>
<?php if (count($this->m_overviews) === 0) { ?>
    <p class="muted">There are no auth tokens yet.</p>
<?php } else { ?>
    <div class="table-wrap">
        <table class="table table-hover" data-sortable>
            <thead>
                <tr>
                    <th data-sort="text">Name</th>
                    <th data-sort="text">Level</th>
                    <th data-sort="text">Description</th>
                    <th data-sort="number">Bundles</th>
                    <th data-sort="number">Created</th>
                    <th data-sort="number">Last used</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->m_overviews as $overview) { ?>
                    <?php
                    $token = $overview->getToken();
                    $tokenPath = htmlspecialchars("/tokens/" . (string) $token->getId());
                    $isLimited = $token->getLevel()->isLimitedToAssignments();
                    $confirm = "Revoke {$token->getName()}? Anything using it will stop being able to fetch "
                        . "certificates.";
                    ?>
                    <tr>
                        <td><a href="<?= $tokenPath; ?>"><?= htmlspecialchars($token->getName()); ?></a></td>
                        <td><?= new ViewTokenLevelBadgePartial($token->getLevel()); ?></td>
                        <td class="break-words"><?= htmlspecialchars($token->getDescription()); ?></td>
                        <?php # "All" sorts as more than any number of bundles. ?>
                        <td data-sort-value="<?= $isLimited ? $overview->getNumBundles() : "Infinity"; ?>">
                            <?= $isLimited ? $overview->getNumBundles() : "All"; ?>
                        </td>
                        <td class="nowrap" data-sort-value="<?= $token->getCreatedAt(); ?>">
                            <?= htmlspecialchars(TimeDisplay::format($token->getCreatedAt())); ?>
                        </td>
                        <td data-sort-value="<?= $token->getLastUsedAt() ?? ""; ?>">
                            <?= new ViewLastUsedPartial($token); ?>
                        </td>
                        <td>
                            <form
                                method="post"
                                action="<?= $tokenPath; ?>/revoke"
                                data-confirm="<?= htmlspecialchars($confirm); ?>"
                            >
                                <button type="submit" class="btn btn-sm btn-danger-outline">Revoke</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <script type="module" src="/js/TokensPage.js"></script>
<?php } ?>
<?php
    }
}
