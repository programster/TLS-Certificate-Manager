<?php

/*
 * An auth token's page: its ID (its username), level, what it's for, when it was created and last used, which
 * certificate bundles it can use (to add and remove them), and a button to revoke it. Its secret is never shown, as
 * only its hash is kept.
 */

use Programster\AbstractView\AbstractView;
use Programster\PgsqlObjects\RecordCollection;

final class ViewTokenPage extends AbstractView
{
    private readonly AuthTokenRecord $m_token;

    /** @var RecordCollection<CertificateBundleRecord> */
    private readonly RecordCollection $m_assignedBundles;

    /** @var RecordCollection<CertificateBundleRecord> */
    private readonly RecordCollection $m_assignableBundles;


    /**
     * @param AuthTokenRecord $token - the token.
     *
     * @param RecordCollection<CertificateBundleRecord> $assignedBundles - the bundles it has been assigned.
     *
     * @param RecordCollection<CertificateBundleRecord> $assignableBundles - the bundles it could be assigned: those it
     * hasn't been already, or none if it's an admin or full reader token, which can use every bundle.
     */
    public function __construct(
        AuthTokenRecord $token,
        RecordCollection $assignedBundles,
        RecordCollection $assignableBundles
    )
    {
        $this->m_token = $token;
        $this->m_assignedBundles = $assignedBundles;
        $this->m_assignableBundles = $assignableBundles;
    }


    protected function renderContent() : void
    {
        $token = $this->m_token;
        $level = $token->getLevel();
        $path = htmlspecialchars("/tokens/" . (string) $token->getId());
        $confirm = "Revoke {$token->getName()}? Anything using it will stop being able to fetch certificates.";
?>
<?= new ViewPageHeaderPartial($token->getName(), $token->getDescription()); ?>
<section class="panel">
    <div class="panel-body">
        <dl class="kv">
            <dt>ID (its username)</dt>
            <dd class="mono"><?= htmlspecialchars((string) $token->getId()); ?></dd>
            <dt>Level</dt>
            <dd><?= new ViewTokenLevelBadgePartial($level); ?> <?= htmlspecialchars($level->getDescription()); ?></dd>
            <dt>Created</dt>
            <dd><?= htmlspecialchars(TimeDisplay::format($token->getCreatedAt())); ?></dd>
            <dt>Last used</dt>
            <dd><?= new ViewLastUsedPartial($token); ?></dd>
            <dt>Secret</dt>
            <dd class="muted">Only shown when the token was created. To replace it, create a new token.</dd>
        </dl>
    </div>
</section>
<section class="panel">
    <div class="panel-body stack">
        <h2 class="panel-title">Certificate bundles it can use</h2>
        <?php if (!$level->isLimitedToAssignments()) { ?>
            <p>As <?= htmlspecialchars($level->getLabel()); ?> tokens can, it can use every certificate bundle.</p>
        <?php } elseif (count($this->m_assignedBundles) === 0) { ?>
            <p class="muted">It hasn't been given any yet.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="table" data-sortable>
                    <thead><tr><th data-sort="text">Name</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($this->m_assignedBundles as $bundle) { ?>
                            <?php $bundleId = htmlspecialchars((string) $bundle->getId()); ?>
                            <tr>
                                <td>
                                    <a href="/certificates/<?= $bundleId; ?>">
                                        <?= htmlspecialchars($bundle->getName()); ?>
                                    </a>
                                </td>
                                <td>
                                    <form method="post" action="<?= $path; ?>/certificates/<?= $bundleId; ?>/remove">
                                        <button type="submit" class="btn btn-sm btn-danger-outline">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
        <?php if (count($this->m_assignableBundles) > 0) { ?>
            <form class="toolbar" method="post" action="<?= $path; ?>/certificates">
                <div class="field">
                    <label class="label" for="certificate_bundle_id">Give it a certificate bundle</label>
                    <select class="input" id="certificate_bundle_id" name="certificate_bundle_id" required>
                        <?php foreach ($this->m_assignableBundles as $bundle) { ?>
                            <option value="<?= htmlspecialchars((string) $bundle->getId()); ?>">
                                <?= htmlspecialchars($bundle->getName()); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Give it</button>
            </form>
        <?php } ?>
    </div>
</section>
<section class="panel">
    <div class="panel-body stack">
        <h2 class="panel-title">Revoke</h2>
        <p>Anything using it will stop being able to fetch certificates straight away.</p>
        <form method="post" action="<?= $path; ?>/revoke" data-confirm="<?= htmlspecialchars($confirm); ?>">
            <button type="submit" class="btn btn-danger">Revoke the token</button>
        </form>
    </div>
</section>
<script type="module" src="/js/TokenPage.js"></script>
<?php
    }
}
