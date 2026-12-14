<?php

/*
 * A certificate bundle's page: what its certificate says, which auth tokens can use it (to add and remove them), and
 * forms to replace its contents, rename it and delete it. Its private key is never shown.
 */

use Programster\AbstractView\AbstractView;
use Programster\PgsqlObjects\RecordCollection;

final class ViewCertificatePage extends AbstractView
{
    private readonly CertificateBundleRecord $m_bundle;
    private readonly AbstractView $m_detailsPanel;

    /** @var RecordCollection<AuthTokenRecord> */
    private readonly RecordCollection $m_assignedTokens;

    /** @var RecordCollection<AuthTokenRecord> */
    private readonly RecordCollection $m_assignableTokens;


    /**
     * @param CertificateBundleRecord $bundle - the bundle.
     *
     * @param AbstractView $detailsPanel - what its certificate says (a ViewCertificateDetailsPartial), or why it
     * couldn't be read (a ViewUnreadableCertificatePartial).
     *
     * @param RecordCollection<AuthTokenRecord> $assignedTokens - the tokens that have been assigned it.
     *
     * @param RecordCollection<AuthTokenRecord> $assignableTokens - the tokens that could be assigned it: readers and
     * certificate creators that haven't been already.
     */
    public function __construct(
        CertificateBundleRecord $bundle,
        AbstractView $detailsPanel,
        RecordCollection $assignedTokens,
        RecordCollection $assignableTokens
    )
    {
        $this->m_bundle = $bundle;
        $this->m_detailsPanel = $detailsPanel;
        $this->m_assignedTokens = $assignedTokens;
        $this->m_assignableTokens = $assignableTokens;
    }


    protected function renderContent() : void
    {
        $bundle = $this->m_bundle;
        $unescapedPath = "/certificates/" . (string) $bundle->getId();
        $path = htmlspecialchars($unescapedPath);
        $replaceButton = new ViewLinkButtonPartial("{$unescapedPath}/replace", "Replace");
        $updated = "Updated " . TimeDisplay::format($bundle->getUpdatedAt());
        $confirmDelete = "Delete {$bundle->getName()}? Services that use it won't be able to fetch it any more.";
?>
<?= new ViewPageHeaderPartial($bundle->getName(), $updated, $replaceButton); ?>
<section class="panel">
    <div class="panel-body">
        <h2 class="panel-title">Certificate</h2>
        <dl class="kv">
            <dt>Bundle ID</dt>
            <dd class="mono"><?= htmlspecialchars((string) $bundle->getId()); ?></dd>
        </dl>
        <?= $this->m_detailsPanel; ?>
    </div>
</section>
<section class="panel">
    <div class="panel-body stack">
        <h2 class="panel-title">Auth tokens that can use it</h2>
        <p class="muted small">Admin and full reader tokens can use every bundle, so they aren't listed.</p>
        <?php if (count($this->m_assignedTokens) === 0) { ?>
            <p class="muted">No reader or certificate creator tokens have been given it.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="table" data-sortable>
                    <thead>
                        <tr>
                            <th data-sort="text">Name</th>
                            <th data-sort="text">Level</th>
                            <th data-sort="number">Last used</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this->m_assignedTokens as $token) { ?>
                            <?php
                            $tokenId = htmlspecialchars((string) $token->getId());
                            $tokenName = htmlspecialchars($token->getName());
                            ?>
                            <tr>
                                <td><a href="/tokens/<?= $tokenId; ?>"><?= $tokenName; ?></a></td>
                                <td><?= new ViewTokenLevelBadgePartial($token->getLevel()); ?></td>
                                <td data-sort-value="<?= $token->getLastUsedAt() ?? ""; ?>">
                                    <?= new ViewLastUsedPartial($token); ?>
                                </td>
                                <td>
                                    <form method="post" action="<?= $path; ?>/tokens/<?= $tokenId; ?>/remove">
                                        <button type="submit" class="btn btn-sm btn-danger-outline">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
        <?php if (count($this->m_assignableTokens) > 0) { ?>
            <form class="toolbar" method="post" action="<?= $path; ?>/tokens">
                <div class="field">
                    <label class="label" for="token_id">Give it to a token</label>
                    <select class="input" id="token_id" name="token_id" required>
                        <?php foreach ($this->m_assignableTokens as $token) { ?>
                            <option value="<?= htmlspecialchars((string) $token->getId()); ?>">
                                <?= htmlspecialchars("{$token->getName()} ({$token->getLevel()->getLabel()})"); ?>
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
        <h2 class="panel-title">Rename</h2>
        <form class="toolbar" method="post" action="<?= $path; ?>/rename">
            <div class="field field-grow">
                <label class="label" for="name">Name</label>
                <input
                    class="input"
                    type="text"
                    id="name"
                    name="name"
                    maxlength="<?= CertificateBundleRecord::MAX_NAME_LENGTH; ?>"
                    value="<?= htmlspecialchars($bundle->getName()); ?>"
                    required
                >
            </div>
            <button type="submit" class="btn">Rename</button>
        </form>
    </div>
</section>
<section class="panel">
    <div class="panel-body stack">
        <h2 class="panel-title">Delete</h2>
        <p>
            Services that use it won't be able to fetch it any more. A tool that uploads its renewals will add it
            again.
        </p>
        <form method="post" action="<?= $path; ?>/delete" data-confirm="<?= htmlspecialchars($confirmDelete); ?>">
            <button type="submit" class="btn btn-danger">Delete the certificate bundle</button>
        </form>
    </div>
</section>
<script type="module" src="/js/CertificatePage.js"></script>
<?php
    }
}
