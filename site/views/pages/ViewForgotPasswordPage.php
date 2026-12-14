<?php

/*
 * The form to ask for a password reset link, by email address (see PasswordResetController).
 */

use Programster\AbstractView\AbstractView;

final class ViewForgotPasswordPage extends AbstractView
{
    private readonly string $m_error;


    /**
     * @param string $error - what was wrong with the last attempt, or "".
     */
    public function __construct(string $error)
    {
        $this->m_error = $error;
    }


    protected function renderContent() : void
    {
?>
<div class="panel">
    <div class="panel-body">
        <div class="sign-in-brand">
            <img src="/favicon.svg" alt="">
            <h1>Reset your password</h1>
        </div>
        <?php if ($this->m_error !== "") { ?>
            <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
        <?php } ?>
        <p>Enter your email address, and if it's an administrator's, we'll email it a link to set a new password.</p>
        <form class="stack" method="post" action="/forgot-password">
            <div class="field">
                <label class="label" for="email">Email address</label>
                <input
                    class="input"
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="email"
                    maxlength="<?= EmailAddress::MAX_LENGTH; ?>"
                    required
                    autofocus
                >
            </div>
            <button type="submit" class="btn btn-primary sign-in-button">Email me a link</button>
        </form>
        <p><a href="/sign-in">Back to signing in</a></p>
    </div>
</div>
<?php
    }
}
