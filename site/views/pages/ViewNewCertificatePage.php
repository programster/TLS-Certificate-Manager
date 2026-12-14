<?php

/*
 * The form to add a certificate bundle, from its PEM files or pasted text.
 */

use Programster\AbstractView\AbstractView;

final class ViewNewCertificatePage extends AbstractView
{
    private readonly CertificateFormValues $m_values;
    private readonly string $m_error;


    /**
     * @param CertificateFormValues $values - what to fill the form with.
     * @param string $error - what was wrong with the form when it was last sent, or "".
     */
    public function __construct(CertificateFormValues $values, string $error)
    {
        $this->m_values = $values;
        $this->m_error = $error;
    }


    protected function renderContent() : void
    {
        $description = "Choose the files certbot made, or paste them. The private key is checked against the "
            . "certificate, and is never shown again.";
?>
<div class="narrow-page">
    <?= new ViewPageHeaderPartial("Add a certificate bundle", $description); ?>
    <?php if ($this->m_error !== "") { ?>
        <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
    <?php } ?>
    <form class="panel" method="post" action="/certificates">
        <div class="panel-body stack">
            <div class="field">
                <label class="label" for="name">Name</label>
                <p class="hint">To know it by, e.g. its domain.</p>
                <input
                    class="input"
                    type="text"
                    id="name"
                    name="name"
                    maxlength="<?= CertificateBundleRecord::MAX_NAME_LENGTH; ?>"
                    value="<?= htmlspecialchars($this->m_values->getName()); ?>"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="id">ID (optional)</label>
                <p class="hint">
                    A UUID. Leave it empty to make a new one, unless a tool that uploads its renewals, such as
                    tls-cert-generator's uploader, has one in its config already.
                </p>
                <input
                    class="input mono"
                    type="text"
                    id="id"
                    name="id"
                    value="<?= htmlspecialchars($this->m_values->getId()); ?>"
                    autocomplete="off"
                >
            </div>
            <?= new ViewPemFieldsPartial($this->m_values); ?>
            <div class="row-actions">
                <button type="submit" class="btn btn-primary">Add the certificate bundle</button>
                <a class="btn" href="/certificates">Cancel</a>
            </div>
        </div>
    </form>
</div>
<script type="module" src="/js/CertificateFormPage.js"></script>
<?php
    }
}
