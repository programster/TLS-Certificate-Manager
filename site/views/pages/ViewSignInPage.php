<?php

/*
 * The sign-in page: a form for an administrator's username and password, which goes on to the page that was asked for
 * once they're right. Before the first administrator exists, it says how to create one instead. It needs no
 * JavaScript.
 */

use Programster\AbstractView\AbstractView;

final class ViewSignInPage extends AbstractView
{
    private readonly string $m_returnTo;
    private readonly string $m_error;
    private readonly bool $m_hasAdmins;
    private readonly bool $m_canResetPasswords;


    /**
     * @param string $returnTo - the path of the page to go to after signing in, already checked to be on this site.
     * @param string $error - what went wrong with the last attempt, or "".
     * @param bool $hasAdmins - whether any administrators exist yet.
     * @param bool $canResetPasswords - whether the site can email password reset links (see EmailSettings).
     */
    public function __construct(string $returnTo, string $error, bool $hasAdmins, bool $canResetPasswords)
    {
        $this->m_returnTo = $returnTo;
        $this->m_error = $error;
        $this->m_hasAdmins = $hasAdmins;
        $this->m_canResetPasswords = $canResetPasswords;
    }


    protected function renderContent() : void
    {
        $createCommand = "docker exec --interactive --tty tls-certificate-manager "
            . "php /var/www/site/scripts/create-admin.php";
?>
<div class="panel">
    <div class="panel-body">
        <div class="sign-in-brand">
            <img src="/favicon.svg" alt="">
            <h1>TLS Certificate Manager</h1>
        </div>
        <?php if ($this->m_error !== "") { ?>
            <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
        <?php } ?>
        <?php if ($this->m_hasAdmins) { ?>
            <form class="stack" method="post" action="/sign-in">
                <input type="hidden" name="return" value="<?= htmlspecialchars($this->m_returnTo); ?>">
                <div class="field">
                    <label class="label" for="username">Username</label>
                    <input
                        class="input"
                        type="text"
                        id="username"
                        name="username"
                        autocomplete="username"
                        autocapitalize="none"
                        required
                        autofocus
                    >
                </div>
                <div class="field">
                    <label class="label" for="password">Password</label>
                    <input
                        class="input"
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>
                <button type="submit" class="btn btn-primary sign-in-button">Sign in</button>
            </form>
            <?php if ($this->m_canResetPasswords) { ?>
                <p><a href="/forgot-password">Forgot your password?</a></p>
            <?php } ?>
        <?php } else { ?>
            <p>
                There are no administrators yet. Create the first one on the server, which asks for a username and a
                password of at least <?= NewAdminPassword::MIN_LENGTH; ?> characters:
            </p>
            <pre class="code-block"><code><?= htmlspecialchars($createCommand); ?></code></pre>
            <p>Then reload this page to sign in.</p>
        <?php } ?>
    </div>
</div>
<?php
    }
}
