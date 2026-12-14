<?php

/*
 * The page a password reset link opens, with the form to set a new password (see PasswordResetController). Opening it
 * doesn't use the link, so a mail program that opens links to check them can't use it up.
 */

use Programster\AbstractView\AbstractView;

final class ViewResetPasswordPage extends AbstractView
{
    private readonly string $m_secret;
    private readonly AdminAccountRecord $m_admin;
    private readonly string $m_error;


    /**
     * @param string $secret - the link's secret, which the form sends back.
     * @param AdminAccountRecord $admin - the administrator the link is for.
     * @param string $error - what was wrong with the last attempt, or "".
     */
    public function __construct(string $secret, AdminAccountRecord $admin, string $error)
    {
        $this->m_secret = $secret;
        $this->m_admin = $admin;
        $this->m_error = $error;
    }


    protected function renderContent() : void
    {
        $minLength = NewAdminPassword::MIN_LENGTH;
?>
<div class="panel">
    <div class="panel-body">
        <div class="sign-in-brand">
            <img src="/favicon.svg" alt="">
            <h1>Set a new password</h1>
        </div>
        <?php if ($this->m_error !== "") { ?>
            <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
        <?php } ?>
        <form class="stack" method="post" action="/reset-password">
            <input type="hidden" name="token" value="<?= htmlspecialchars($this->m_secret); ?>">
            <div class="field">
                <label class="label" for="username">Username</label>
                <input
                    class="input"
                    type="text"
                    id="username"
                    name="username"
                    autocomplete="username"
                    value="<?= htmlspecialchars($this->m_admin->getUsername()); ?>"
                    readonly
                >
            </div>
            <div class="field">
                <label class="label" for="new_password">New password</label>
                <p class="hint">At least <?= $minLength; ?> characters.</p>
                <input
                    class="input"
                    type="password"
                    id="new_password"
                    name="new_password"
                    autocomplete="new-password"
                    minlength="<?= $minLength; ?>"
                    required
                    autofocus
                >
            </div>
            <div class="field">
                <label class="label" for="confirm_password">New password again</label>
                <input
                    class="input"
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    autocomplete="new-password"
                    minlength="<?= $minLength; ?>"
                    required
                >
            </div>
            <button type="submit" class="btn btn-primary sign-in-button">Set the new password</button>
        </form>
    </div>
</div>
<?php
    }
}
