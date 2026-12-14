<?php

/*
 * The form to create an auth token: its name, what it's for, its level, and, for readers and certificate creators,
 * which certificate bundles it can use.
 */

use Programster\AbstractView\AbstractView;
use Programster\PgsqlObjects\RecordCollection;

final class ViewNewTokenPage extends AbstractView
{
    private readonly TokenFormValues $m_values;
    private readonly string $m_error;

    /** @var RecordCollection<CertificateBundleRecord> */
    private readonly RecordCollection $m_bundles;


    /**
     * @param TokenFormValues $values - what to fill the form with.
     * @param string $error - what was wrong with the form when it was last sent, or "".
     * @param RecordCollection<CertificateBundleRecord> $bundles - every certificate bundle, by name.
     */
    public function __construct(TokenFormValues $values, string $error, RecordCollection $bundles)
    {
        $this->m_values = $values;
        $this->m_error = $error;
        $this->m_bundles = $bundles;
    }


    protected function renderContent() : void
    {
        $description = "Its secret is shown once, when it's created, as only a hash of it is kept.";
?>
<div class="narrow-page">
    <?= new ViewPageHeaderPartial("Create an auth token", $description); ?>
    <?php if ($this->m_error !== "") { ?>
        <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
    <?php } ?>
    <form class="panel" method="post" action="/tokens">
        <div class="panel-body stack">
            <div class="field">
                <label class="label" for="name">Name</label>
                <p class="hint">To know it by, e.g. the service that will use it. No two tokens can share one.</p>
                <input
                    class="input"
                    type="text"
                    id="name"
                    name="name"
                    maxlength="<?= AuthTokenRecord::MAX_NAME_LENGTH; ?>"
                    value="<?= htmlspecialchars($this->m_values->getName()); ?>"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="description">Description (optional)</label>
                <input
                    class="input"
                    type="text"
                    id="description"
                    name="description"
                    maxlength="<?= AuthTokenRecord::MAX_DESCRIPTION_LENGTH; ?>"
                    value="<?= htmlspecialchars($this->m_values->getDescription()); ?>"
                >
            </div>
            <fieldset class="field">
                <legend class="label">Level</legend>
                <?php foreach (AuthTokenLevel::cases() as $level) { ?>
                    <?php $isLimited = $level->isLimitedToAssignments() ? "true" : "false"; ?>
                    <label class="check">
                        <input
                            type="radio"
                            name="level"
                            value="<?= $level->value; ?>"
                            data-limited-to-assignments="<?= $isLimited; ?>"
                            <?= ($level === $this->m_values->getLevel()) ? "checked" : ""; ?>
                        >
                        <span>
                            <strong><?= htmlspecialchars($level->getLabel()); ?></strong>:
                            <?= htmlspecialchars($level->getDescription()); ?>
                        </span>
                    </label>
                <?php } ?>
            </fieldset>
            <fieldset class="field" data-assignments>
                <legend class="label">Certificate bundles it can use</legend>
                <?php if (count($this->m_bundles) === 0) { ?>
                    <p class="muted">There are no certificate bundles yet.</p>
                <?php } else { ?>
                    <label class="check check-all">
                        <input type="checkbox" data-select-all="bundles">
                        <span>All of them</span>
                    </label>
                    <div class="check-list" data-select-all-list="bundles">
                        <?php foreach ($this->m_bundles as $bundle) { ?>
                            <?php $bundleId = (string) $bundle->getId(); ?>
                            <label class="check">
                                <input
                                    type="checkbox"
                                    name="certificate_bundle_ids[]"
                                    value="<?= htmlspecialchars($bundleId); ?>"
                                    <?= $this->m_values->isBundleTicked($bundleId) ? "checked" : ""; ?>
                                >
                                <span><?= htmlspecialchars($bundle->getName()); ?></span>
                            </label>
                        <?php } ?>
                    </div>
                <?php } ?>
                <p class="hint" data-unlimited-note hidden>This level can use every bundle, so none are chosen.</p>
            </fieldset>
            <div class="row-actions">
                <button type="submit" class="btn btn-primary">Create the token</button>
                <a class="btn" href="/tokens">Cancel</a>
            </div>
        </div>
    </form>
</div>
<script type="module" src="/js/NewTokenPage.js"></script>
<?php
    }
}
