<?php

/*
 * The form to replace a certificate bundle's contents, e.g. with a certificate that was renewed by hand. Its ID and
 * name stay the same, so the services that use it carry on.
 */

use Programster\AbstractView\AbstractView;

final class ViewReplaceCertificatePage extends AbstractView
{
    private readonly CertificateBundleRecord $m_bundle;
    private readonly CertificateFormValues $m_values;
    private readonly string $m_error;


    /**
     * @param CertificateBundleRecord $bundle - the bundle whose contents are being replaced.
     * @param CertificateFormValues $values - what to fill the form with.
     * @param string $error - what was wrong with the form when it was last sent, or "".
     */
    public function __construct(CertificateBundleRecord $bundle, CertificateFormValues $values, string $error)
    {
        $this->m_bundle = $bundle;
        $this->m_values = $values;
        $this->m_error = $error;
    }


    protected function renderContent() : void
    {
        $path = "/certificates/" . (string) $this->m_bundle->getId();
        $description = "The services that use it get the new certificate the next time they fetch it.";
?>
<div class="narrow-page">
    <?= new ViewPageHeaderPartial("Replace " . $this->m_bundle->getName(), $description); ?>
    <?php if ($this->m_error !== "") { ?>
        <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
    <?php } ?>
    <form class="panel" method="post" action="<?= htmlspecialchars($path); ?>/replace">
        <div class="panel-body stack">
            <?= new ViewPemFieldsPartial($this->m_values); ?>
            <div class="row-actions">
                <button type="submit" class="btn btn-primary">Replace the contents</button>
                <a class="btn" href="<?= htmlspecialchars($path); ?>">Cancel</a>
            </div>
        </div>
    </form>
</div>
<script type="module" src="/js/CertificateFormPage.js"></script>
<?php
    }
}
