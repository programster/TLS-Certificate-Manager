<?php

/*
 * Every auth token: its name, level, what it's for, how many certificate bundles it can use, and when it was created
 * and last used, each with a button to revoke it. A token's secret is never shown, as only its hash is kept. The admin
 * token set in the environment is listed too, but can only be changed there.
 */

use Programster\AbstractView\AbstractView;

final class ViewTokensPage extends AbstractView
{
    private readonly TokenOverviewCollection $m_overviews;
    private readonly EnvironmentAdminToken $m_environmentToken;


    /**
     * @param TokenOverviewCollection $overviews - every token in the database, by name.
     * @param EnvironmentAdminToken $environmentToken - the admin token set in the environment.
     */
    public function __construct(TokenOverviewCollection $overviews, EnvironmentAdminToken $environmentToken)
    {
        $this->m_overviews = $overviews;
        $this->m_environmentToken = $environmentToken;
    }


    protected function renderContent() : void
    {
        $section = SiteSection::TOKENS;
        $createButton = new ViewLinkButtonPartial("/tokens/new", "Create an auth token");
?>
<?= new ViewPageHeaderPartial($section->getLabel(), $section->getDescription(), $createButton); ?>
<div class="table-wrap">
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Name</th>
                <th>Level</th>
                <th>Description</th>
                <th>Bundles</th>
                <th>Created</th>
                <th>Last used</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->m_overviews as $overview) { ?>
                <?php
                $token = $overview->getToken();
                $tokenPath = htmlspecialchars("/tokens/" . (string) $token->getId());
                $isLimited = $token->getLevel()->isLimitedToAssignments();
                $confirm = "Revoke {$token->getName()}? Anything using it will stop being able to fetch certificates.";
                ?>
                <tr>
                    <td><a href="<?= $tokenPath; ?>"><?= htmlspecialchars($token->getName()); ?></a></td>
                    <td><?= new ViewTokenLevelBadgePartial($token->getLevel()); ?></td>
                    <td class="break-words"><?= htmlspecialchars($token->getDescription()); ?></td>
                    <td><?= $isLimited ? $overview->getNumBundles() : "All"; ?></td>
                    <td class="nowrap"><?= htmlspecialchars(TimeDisplay::format($token->getCreatedAt())); ?></td>
                    <td><?= new ViewLastUsedPartial($token); ?></td>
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
            <tr>
                <td>
                    Environment admin token
                    <div class="muted small mono"><?= htmlspecialchars($this->m_environmentToken->getId()); ?></div>
                </td>
                <td><?= new ViewTokenLevelBadgePartial(AuthTokenLevel::ADMIN); ?></td>
                <td class="muted" colspan="5">
                    Set by ADMIN_AUTH_TOKEN_ID and ADMIN_AUTH_TOKEN_HASH, so it can only be changed or removed there.
                </td>
            </tr>
        </tbody>
    </table>
</div>
<script type="module" src="/js/ConfirmPage.js"></script>
<?php
    }
}
