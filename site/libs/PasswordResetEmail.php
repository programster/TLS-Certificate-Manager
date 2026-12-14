<?php

/*
 * The email with a password reset link, in HTML (see ViewPasswordResetEmail) and in plaintext, for mail programs that
 * don't show HTML.
 */

use Programster\Phpmailer\Contact;
use Programster\Phpmailer\ContactCollection;
use Programster\Phpmailer\ExceptionFailedToSendEmail;

final readonly class PasswordResetEmail
{
    private AdminAccountRecord $m_admin;
    private string $m_url;


    /**
     * @param AdminAccountRecord $admin - the administrator to send it to, who must have an email address.
     * @param string $url - the link.
     */
    public function __construct(AdminAccountRecord $admin, string $url)
    {
        $this->m_admin = $admin;
        $this->m_url = $url;
    }


    /**
     * Send the email to the administrator's address.
     * @throws ExceptionFailedToSendEmail - if it couldn't be sent.
     */
    public function send(EmailSettings $settings) : void
    {
        $lifetime = PasswordResetTokens::LIFETIME_DESCRIPTION;
        $username = $this->m_admin->getUsername();

        $plaintext = "Someone asked to reset the password of {$username}, on the TLS Certificate Manager. To set a new "
            . "one, open this link:\n\n{$this->m_url}\n\nThe link works once, for {$lifetime}.\n\nIf you didn't ask "
            . "for this, you can ignore this email, and your password won't change.";

        $html = (string) new ViewPasswordResetEmail($username, $this->m_url, $lifetime);
        $to = new ContactCollection(new Contact($this->m_admin->getEmailAddress()->toString(), $username));

        $settings->createEmailer()->send(
            subject: "Reset your TLS Certificate Manager password",
            plaintextMessage: $plaintext,
            htmlMessage: $html,
            to: $to
        );
    }
}
