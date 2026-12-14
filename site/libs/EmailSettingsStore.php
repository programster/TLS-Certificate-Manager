<?php

/*
 * The email settings saved on the web interface's Settings page, in the email_settings table, which has one row at
 * most. They override any in the environment (see SiteEmail).
 */

use Programster\PgsqlLib\PgSqlConnection;
use Programster\Phpmailer\SecurityProtocol;

final readonly class EmailSettingsStore
{
    private PgSqlConnection $m_db;


    public function __construct(PgSqlConnection $db)
    {
        $this->m_db = $db;
    }


    public static function create() : self
    {
        return new self(SiteSpecific::getDb());
    }


    public function hasSettings() : bool
    {
        return (count($this->m_db->query('SELECT 1 FROM "email_settings"')->getRows()) > 0);
    }


    /**
     * @throws ExceptionEmailNotSetUp - if none have been saved.
     * @throws RuntimeException - if the saved ones are no longer valid, which saving them should have stopped.
     */
    public function loadSettings() : EmailSettings
    {
        $rows = $this->m_db->query('SELECT * FROM "email_settings"')->getRows();
        $row = $rows[0] ?? null;

        if (!is_array($row))
        {
            throw new ExceptionEmailNotSetUp();
        }

        $security = SecurityProtocol::tryFrom((string) $row['smtp_security']);

        if ($security === null)
        {
            $message = "The saved SMTP security, " . json_encode($row['smtp_security']) . ", isn't one.";
            throw new RuntimeException($message);
        }

        return new EmailSettings(
            (string) $row['smtp_host'],
            (int) $row['smtp_port'],
            (string) $row['smtp_user'],
            (string) $row['smtp_password'],
            $security,
            new EmailAddress((string) $row['from_address']),
            (string) $row['from_name'],
            (string) $row['site_url']
        );
    }


    /**
     * Save the settings, replacing any saved before.
     */
    public function save(EmailSettings $settings, int $now) : void
    {
        $query =
            'INSERT INTO "email_settings" ("id", "smtp_host", "smtp_port", "smtp_user", "smtp_password", '
            . '"smtp_security", "from_address", "from_name", "site_url", "updated_at") '
            . 'VALUES (true, $1, $2, $3, $4, $5, $6, $7, $8, $9) '
            . 'ON CONFLICT ("id") DO UPDATE SET "smtp_host" = $1, "smtp_port" = $2, "smtp_user" = $3, '
            . '"smtp_password" = $4, "smtp_security" = $5, "from_address" = $6, "from_name" = $7, "site_url" = $8, '
            . '"updated_at" = $9';

        $params = [
            $settings->getSmtpHost(),
            $settings->getSmtpPort(),
            $settings->getSmtpUser(),
            $settings->getSmtpPassword(),
            $settings->getSecurityProtocol()->value,
            $settings->getFromAddress()->toString(),
            $settings->getFromName(),
            $settings->getSiteUrl(),
            $now,
        ];

        $this->m_db->query($query, $params);
    }


    /**
     * Remove the saved settings, so the environment's are used, if it has any.
     */
    public function delete() : void
    {
        $this->m_db->query('DELETE FROM "email_settings"');
    }
}
