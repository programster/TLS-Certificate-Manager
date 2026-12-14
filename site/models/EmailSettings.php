<?php

/*
 * How the site sends email, which it only does for password reset links and test emails: the SMTP server to send
 * through, who the emails are from, and the site's own address, which the links point to. They're set on the Settings
 * page, or in the environment (see SiteEmail), so the messages name both the field and the setting. The links are
 * built from this, rather than from the request's Host header, which whoever asks for a reset could set, to have the
 * link sent to them point to their own site.
 */

use Programster\Phpmailer\Contact;
use Programster\Phpmailer\PhpMailerEmailer;
use Programster\Phpmailer\SecurityProtocol;

final readonly class EmailSettings
{
    private string $m_smtpHost;
    private int $m_smtpPort;
    private string $m_smtpUser;
    private string $m_smtpPassword;
    private SecurityProtocol $m_securityProtocol;
    private EmailAddress $m_fromAddress;
    private string $m_fromName;
    private string $m_siteUrl;


    /**
     * @param string $smtpHost - the SMTP server's host name or address.
     *
     * @param int $smtpPort - the port it listens on.
     *
     * @param string $smtpUser - the username to sign in to it with.
     *
     * @param string $smtpPassword - that user's password.
     *
     * @param SecurityProtocol $securityProtocol - how to encrypt the connection to it.
     *
     * @param EmailAddress $fromAddress - the address the emails are from.
     *
     * @param string $fromName - the name they're from.
     *
     * @param string $siteUrl - the address the site is reached at, e.g. "https://certs.example.com", with no path. A
     * trailing slash is removed.
     *
     * @throws InvalidArgumentException - if a setting is empty, the port isn't one, or the site's address isn't an
     * http:// or https:// address with no path, query or fragment, saying which.
     */
    public function __construct(
        string $smtpHost,
        int $smtpPort,
        string $smtpUser,
        string $smtpPassword,
        SecurityProtocol $securityProtocol,
        EmailAddress $fromAddress,
        string $fromName,
        string $siteUrl
    )
    {
        $requiredSettings = [
            "SMTP server (SMTP_HOST)" => $smtpHost,
            "SMTP username (SMTP_USER)" => $smtpUser,
            "SMTP password (SMTP_PASSWORD)" => $smtpPassword,
            "from name (EMAIL_FROM_NAME)" => $fromName,
        ];

        foreach ($requiredSettings as $description => $value)
        {
            if (trim($value) === "")
            {
                throw new InvalidArgumentException("The {$description} mustn't be empty.");
            }
        }

        if ($smtpPort < 1 || $smtpPort > 65535)
        {
            throw new InvalidArgumentException("The SMTP port (SMTP_PORT) must be from 1 to 65535, not {$smtpPort}.");
        }

        $this->m_smtpHost = $smtpHost;
        $this->m_smtpPort = $smtpPort;
        $this->m_smtpUser = $smtpUser;
        $this->m_smtpPassword = $smtpPassword;
        $this->m_securityProtocol = $securityProtocol;
        $this->m_fromAddress = $fromAddress;
        $this->m_fromName = $fromName;
        $this->m_siteUrl = self::checkSiteUrl($siteUrl);
    }


    /**
     * Read the settings from the Settings page's form. An empty port is 587, and an empty password keeps the one
     * they're replacing, as the form never shows it.
     *
     * @param array<mixed> $body - the form's fields.
     *
     * @param string $currentPassword - the password of the settings in use, or "" if there are none.
     *
     * @return EmailSettings
     *
     * @throws InvalidArgumentException - if a field is missing or invalid, saying which.
     */
    public static function createFromForm(array $body, string $currentPassword) : self
    {
        $readField = function (string $name) use ($body) : string {
            $value = $body[$name] ?? "";
            return is_string($value) ? trim($value) : "";
        };

        $portValue = $readField("smtp_port");

        if ($portValue !== "" && !ctype_digit($portValue))
        {
            $message = "The SMTP port must be a whole number, not " . json_encode($portValue) . ".";
            throw new InvalidArgumentException($message);
        }

        $security = SecurityProtocol::tryFrom($readField("smtp_security"));

        if ($security === null)
        {
            throw new InvalidArgumentException("Choose how to secure the connection to the SMTP server.");
        }

        # Not trimmed, as a password's spaces are part of it.
        $password = is_string($body["smtp_password"] ?? null) ? $body["smtp_password"] : "";

        return new self(
            $readField("smtp_host"),
            ($portValue === "") ? 587 : (int) $portValue,
            $readField("smtp_user"),
            ($password === "") ? $currentPassword : $password,
            $security,
            new EmailAddress($readField("from_address")),
            $readField("from_name"),
            $readField("site_url")
        );
    }


    /**
     * Create the emailer that sends through the SMTP server.
     */
    public function createEmailer() : PhpMailerEmailer
    {
        return new PhpMailerEmailer(
            smtpHost: $this->m_smtpHost,
            smtpUser: $this->m_smtpUser,
            smtpPassword: $this->m_smtpPassword,
            securityProtocol: $this->m_securityProtocol,
            from: new Contact($this->m_fromAddress->toString(), $this->m_fromName),
            smtpPort: $this->m_smtpPort,
            timeoutSeconds: 10
        );
    }


    /**
     * The full address of a path on the site, e.g. "/reset-password?token=..." to "https://certs.example.com/...".
     * @throws LogicException - if the path doesn't start with a "/".
     */
    public function createSiteUrl(string $path) : string
    {
        if (!str_starts_with($path, "/"))
        {
            throw new LogicException("A path on the site must start with a \"/\", unlike " . json_encode($path) . ".");
        }

        return $this->m_siteUrl . $path;
    }


    /**
     * @return string - the site's address, without a trailing slash.
     *
     * @throws InvalidArgumentException - if it isn't an http:// or https:// address with a host, and no path, query
     * or fragment.
     */
    private static function checkSiteUrl(string $siteUrl) : string
    {
        $trimmed = rtrim(trim($siteUrl), "/");
        $parts = parse_url($trimmed);

        $isValid = (
               is_array($parts)
            && in_array(strtolower($parts['scheme'] ?? ""), ["http", "https"], true)
            && ($parts['host'] ?? "") !== ""
            && !isset($parts['user'])
            && !isset($parts['path'])
            && !isset($parts['query'])
            && !isset($parts['fragment'])
        );

        if (!$isValid)
        {
            $message = "The site's address (SITE_URL) must be the address it's reached at, e.g. "
                . "\"https://certs.example.com\", with no path, not " . json_encode($siteUrl, JSON_UNESCAPED_SLASHES) . ".";

            throw new InvalidArgumentException($message);
        }

        return $trimmed;
    }


    # Accessors
    public function getSmtpHost() : string { return $this->m_smtpHost; }
    public function getSmtpPort() : int { return $this->m_smtpPort; }
    public function getSmtpUser() : string { return $this->m_smtpUser; }
    public function getSmtpPassword() : string { return $this->m_smtpPassword; }
    public function getSecurityProtocol() : SecurityProtocol { return $this->m_securityProtocol; }
    public function getFromAddress() : EmailAddress { return $this->m_fromAddress; }
    public function getFromName() : string { return $this->m_fromName; }
    public function getSiteUrl() : string { return $this->m_siteUrl; }
}
