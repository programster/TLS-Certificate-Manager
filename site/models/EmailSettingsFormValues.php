<?php

/*
 * What the Settings page's email form shows: the settings in use, the defaults when there are none, or what was just
 * sent, when it was wrong. The SMTP password is never shown, so it only says whether there is one.
 */

use Programster\Phpmailer\SecurityProtocol;

final readonly class EmailSettingsFormValues
{
    private string $m_smtpHost;
    private string $m_smtpPort;
    private string $m_smtpUser;
    private bool $m_hasPassword;
    private SecurityProtocol $m_securityProtocol;
    private string $m_fromAddress;
    private string $m_fromName;
    private string $m_siteUrl;


    public function __construct(
        string $smtpHost,
        string $smtpPort,
        string $smtpUser,
        bool $hasPassword,
        SecurityProtocol $securityProtocol,
        string $fromAddress,
        string $fromName,
        string $siteUrl
    )
    {
        $this->m_smtpHost = $smtpHost;
        $this->m_smtpPort = $smtpPort;
        $this->m_smtpUser = $smtpUser;
        $this->m_hasPassword = $hasPassword;
        $this->m_securityProtocol = $securityProtocol;
        $this->m_fromAddress = $fromAddress;
        $this->m_fromName = $fromName;
        $this->m_siteUrl = $siteUrl;
    }


    /**
     * The defaults, for when the site has no email settings yet.
     */
    public static function createEmpty() : self
    {
        return new self("", "587", "", false, SecurityProtocol::TLS, "", "TLS Certificate Manager", "");
    }


    public static function createFromSettings(EmailSettings $settings) : self
    {
        return new self(
            $settings->getSmtpHost(),
            (string) $settings->getSmtpPort(),
            $settings->getSmtpUser(),
            true,
            $settings->getSecurityProtocol(),
            $settings->getFromAddress()->toString(),
            $settings->getFromName(),
            $settings->getSiteUrl()
        );
    }


    /**
     * What was sent in the form, to show it again with what was wrong with it.
     * @param array<mixed> $body - the form's fields.
     * @param bool $hasPassword - whether there's a password in use already, which an empty one keeps.
     */
    public static function createFromForm(array $body, bool $hasPassword) : self
    {
        $readField = function (string $name) use ($body) : string {
            $value = $body[$name] ?? "";
            return is_string($value) ? trim($value) : "";
        };

        return new self(
            $readField("smtp_host"),
            $readField("smtp_port"),
            $readField("smtp_user"),
            $hasPassword,
            SecurityProtocol::tryFrom($readField("smtp_security")) ?? SecurityProtocol::TLS,
            $readField("from_address"),
            $readField("from_name"),
            $readField("site_url")
        );
    }


    # Accessors
    public function getSmtpHost() : string { return $this->m_smtpHost; }
    public function getSmtpPort() : string { return $this->m_smtpPort; }
    public function getSmtpUser() : string { return $this->m_smtpUser; }
    public function hasPassword() : bool { return $this->m_hasPassword; }
    public function getSecurityProtocol() : SecurityProtocol { return $this->m_securityProtocol; }
    public function getFromAddress() : string { return $this->m_fromAddress; }
    public function getFromName() : string { return $this->m_fromName; }
    public function getSiteUrl() : string { return $this->m_siteUrl; }
}
