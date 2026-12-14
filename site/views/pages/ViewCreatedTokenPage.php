<?php

/*
 * Shown once, straight after an auth token is created: its ID and secret, to give to the service that will use it, as
 * HTTP basic auth's username and password. The secret is never available again, as only its hash is kept, so the
 * response mustn't be cached (see TokensController).
 */

use Programster\AbstractView\AbstractView;

final class ViewCreatedTokenPage extends AbstractView
{
    private readonly NewAuthToken $m_newToken;
    private readonly string $m_siteUrl;


    /**
     * @param NewAuthToken $newToken - the token, with its secret.
     * @param string $siteUrl - the address services reach the site at, e.g. "https://certs.example.com".
     */
    public function __construct(NewAuthToken $newToken, string $siteUrl)
    {
        $this->m_newToken = $newToken;
        $this->m_siteUrl = $siteUrl;
    }


    protected function renderContent() : void
    {
        $token = $this->m_newToken->getToken();
        $tokenId = (string) $token->getId();
        $secret = $this->m_newToken->getSecret();
        $envLines = "CERTS_URL={$this->m_siteUrl}\nCERTS_USERNAME={$tokenId}\nCERTS_PASSWORD={$secret}\n";

        $values = [
            ['token-id', "ID (the username)", $tokenId],
            ['token-secret', "Secret (the password)", $secret],
        ];
?>
<div class="narrow-page">
    <?= new ViewPageHeaderPartial("Created " . $token->getName(), ""); ?>
    <div class="alert alert-warning" role="alert">
        <p>
            Copy the secret now. It won't be shown again, as only a hash of it is kept. If it's lost, revoke the token
            and create another.
        </p>
    </div>
    <section class="panel">
        <div class="panel-body stack">
            <?php foreach ($values as [$id, $label, $value]) { ?>
                <div class="field">
                    <span class="label"><?= htmlspecialchars($label); ?></span>
                    <div class="secret">
                        <code id="<?= $id; ?>"><?= htmlspecialchars($value); ?></code>
                        <button type="button" class="btn btn-sm" data-copy="<?= $id; ?>">Copy</button>
                    </div>
                </div>
            <?php } ?>
            <div class="field">
                <span class="label">As a downloader's settings</span>
                <p class="hint">e.g. the cert-downloader's environment file.</p>
                <div class="secret">
                    <pre class="code-block" id="token-env"><code><?= htmlspecialchars($envLines); ?></code></pre>
                    <button type="button" class="btn btn-sm" data-copy="token-env">Copy</button>
                </div>
            </div>
        </div>
    </section>
    <p class="row-actions">
        <a class="btn btn-primary" href="/tokens/<?= htmlspecialchars($tokenId); ?>">Go to the token</a>
        <a class="btn" href="/tokens">All tokens</a>
    </p>
</div>
<script type="module" src="/js/CreatedTokenPage.js"></script>
<?php
    }
}
