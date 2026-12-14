<?php

/*
 * The fields for a certificate bundle's contents, as PEM text, each of which can also be filled from a file (see
 * PemFileFields.ts), e.g. certbot's cert.pem, chain.pem, fullchain.pem and privkey.pem. The private key is never
 * filled in again when the form is shown again, so it's never sent back to the browser.
 */

use Programster\AbstractView\AbstractView;

final class ViewPemFieldsPartial extends AbstractView
{
    private readonly CertificateFormValues $m_values;


    /**
     * @param CertificateFormValues $values - what to fill the fields with, e.g. what was sent, when it's shown again.
     */
    public function __construct(CertificateFormValues $values)
    {
        $this->m_values = $values;
    }


    protected function renderContent() : void
    {
        $fields = [
            ['cert', "Certificate", "e.g. cert.pem", $this->m_values->getCert(), true],
            ['chain', "Chain", "The certificates that issued it, e.g. chain.pem", $this->m_values->getChain(), false],
            [
                'fullchain',
                "Fullchain",
                "The certificate followed by the chain, e.g. fullchain.pem. Leave it empty to make it from them.",
                $this->m_values->getFullchain(),
                false,
            ],
            ['private_key', "Private key", "e.g. privkey.pem. It's checked against the certificate.", "", true],
        ];
?>
<?php foreach ($fields as [$name, $label, $hint, $value, $isRequired]) { ?>
    <div class="field">
        <label class="label" for="<?= $name; ?>"><?= htmlspecialchars($label); ?></label>
        <p class="hint"><?= htmlspecialchars($hint); ?></p>
        <input class="input" type="file" accept=".pem,.crt,.key,.cer,text/plain" data-pem-file-for="<?= $name; ?>">
        <textarea
            class="input input-pem"
            id="<?= $name; ?>"
            name="<?= $name; ?>"
            spellcheck="false"
            autocomplete="off"
            placeholder="-----BEGIN ..."
            <?= $isRequired ? "required" : ""; ?>
        ><?= htmlspecialchars($value); ?></textarea>
    </div>
<?php } ?>
<?php
    }
}
