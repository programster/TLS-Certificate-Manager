<?php

/*
 * What a bundle's certificate says: who it's for, who issued it, when it's valid, its fingerprint, and whether the rest
 * of the bundle goes with it, with any problems above. The private key is never shown, only whether it matches.
 */

use Programster\AbstractView\AbstractView;

final class ViewCertificateDetailsPartial extends AbstractView
{
    private readonly CertificateDetails $m_details;
    private readonly int $m_now;


    /**
     * @param CertificateDetails $details - what the certificate says.
     * @param int $now - the time to judge its expiry by.
     */
    public function __construct(CertificateDetails $details, int $now)
    {
        $this->m_details = $details;
        $this->m_now = $now;
    }


    protected function renderContent() : void
    {
        $details = $this->m_details;
        $problems = $details->getProblems($this->m_now);
        $numChain = $details->getNumChainCertificates();
        $keyTone = $details->doesKeyMatch() ? "success" : "danger";
        $keyLabel = $details->doesKeyMatch() ? "Matches the certificate" : "Doesn't match the certificate";
?>
<?php if (count($problems) > 0) { ?>
    <div class="alert alert-warning">
        <ul>
            <?php foreach ($problems as $problem) { ?>
                <li><?= htmlspecialchars($problem); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>
<dl class="kv">
    <dt>Common name</dt>
    <dd><?= htmlspecialchars($details->getCommonName()); ?></dd>
    <dt>Valid for</dt>
    <dd class="break-words"><?= htmlspecialchars(implode(", ", $details->getSubjectAltNames())); ?></dd>
    <dt>Issued by</dt>
    <dd><?= htmlspecialchars($details->getIssuer()); ?></dd>
    <dt>Valid from</dt>
    <dd><?= htmlspecialchars(TimeDisplay::format($details->getValidFrom())); ?></dd>
    <dt>Expires</dt>
    <dd>
        <?= htmlspecialchars(TimeDisplay::format($details->getValidTo())); ?>
        (<?= htmlspecialchars(TimeDisplay::describeUntil($details->getValidTo())); ?>)
        <?= new ViewExpiryBadgePartial($details->getExpiryStatus($this->m_now)); ?>
    </dd>
    <dt>Serial number</dt>
    <dd class="mono break-words"><?= htmlspecialchars($details->getSerialNumber()); ?></dd>
    <dt>SHA-256 fingerprint</dt>
    <dd class="mono break-words"><?= htmlspecialchars($details->getFingerprint()); ?></dd>
    <dt>Chain</dt>
    <dd><?= $numChain; ?> certificate<?= ($numChain === 1) ? "" : "s"; ?></dd>
    <dt>Private key</dt>
    <dd><span class="badge tone-<?= $keyTone; ?>"><?= $keyLabel; ?></span></dd>
</dl>
<?php
    }
}
