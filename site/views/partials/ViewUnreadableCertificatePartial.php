<?php

/*
 * Says that a bundle's certificate couldn't be read, e.g. as it was uploaded through the API with something that isn't
 * a certificate, and why.
 */

use Programster\AbstractView\AbstractView;

final class ViewUnreadableCertificatePartial extends AbstractView
{
    private readonly string $m_error;


    public function __construct(string $error)
    {
        $this->m_error = $error;
    }


    protected function renderContent() : void
    {
?>
<div class="alert alert-danger">
    <p>The certificate couldn't be read: <?= htmlspecialchars($this->m_error); ?></p>
    <p>Replace it with a certificate and its private key.</p>
</div>
<?php
    }
}
