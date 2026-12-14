<?php

/*
 * The HTML of the email with a password reset link (see PasswordResetEmail, which also makes its plaintext version).
 * Its styles are inline, as mail programs ignore stylesheets.
 */

use Programster\AbstractView\AbstractView;

final class ViewPasswordResetEmail extends AbstractView
{
    private readonly string $m_username;
    private readonly string $m_url;
    private readonly string $m_lifetime;


    /**
     * @param string $username - the administrator's username.
     * @param string $url - the link.
     * @param string $lifetime - how long it works for, e.g. "an hour".
     */
    public function __construct(string $username, string $url, string $lifetime)
    {
        $this->m_username = $username;
        $this->m_url = $url;
        $this->m_lifetime = $lifetime;
    }


    protected function renderContent() : void
    {
        $url = htmlspecialchars($this->m_url);
?>
<!DOCTYPE html>
<html lang="en-GB">
<body style="font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; line-height: 1.5;">
    <p>Someone asked to reset the password of <strong><?= htmlspecialchars($this->m_username); ?></strong>, on the
    TLS Certificate Manager. To set a new one, open this link:</p>
    <p>
        <a
            href="<?= $url; ?>"
            style="display: inline-block; padding: 8px 16px; border-radius: 6px; background: #4f46e5; color: #ffffff;"
        >Set a new password</a>
    </p>
    <p>Or copy this address into your browser: <?= $url; ?></p>
    <p>The link works once, for <?= htmlspecialchars($this->m_lifetime); ?>.</p>
    <p>If you didn't ask for this, you can ignore this email, and your password won't change.</p>
</body>
</html>
<?php
    }
}
