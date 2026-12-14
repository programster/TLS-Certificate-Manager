<?php

/*
 * The site's settings for this installation, from the .env file that docker/startup.sh writes from the container's
 * environment (see .env.example). Each is checked as it's read, so a missing or invalid setting stops the site with a
 * message naming it, rather than failing later.
 */

use Programster\Phpmailer\SecurityProtocol;

final readonly class Config
{
    # The settings that only matter for sending email, which need SMTP_HOST, so they can't be set on their own.
    private const array EMAIL_SETTING_NAMES = [
        "SMTP_PORT",
        "SMTP_USER",
        "SMTP_PASSWORD",
        "SMTP_SECURITY",
        "EMAIL_FROM_ADDRESS",
        "EMAIL_FROM_NAME",
        "SITE_URL",
    ];

    private EnvironmentEnum $m_environment;
    private string $m_dbHost;
    private int $m_dbPort;
    private string $m_dbName;
    private string $m_dbUser;
    private string $m_dbPassword;
    private ProxyModeEnum $m_proxyMode;
    private IpRangeCollection $m_trustedProxies;
    private ?EmailSettings $m_emailSettings;


    /**
     * @param EnvironmentEnum $environment - the kind of installation.
     *
     * @param string $dbHost - the database server's host name or address.
     *
     * @param int $dbPort - the port the database server listens on.
     *
     * @param string $dbName - the database's name.
     *
     * @param string $dbUser - the user to connect as.
     *
     * @param string $dbPassword - that user's password.
     *
     * @param ProxyModeEnum $proxyMode - how requests reach the site, which decides which header says the address a
     * request really came from.
     *
     * @param IpRangeCollection $trustedProxies - the reverse proxies in front of the site, whose header is believed.
     * A request from anywhere else is taken to come from its own address, whatever its headers say, so a client can't
     * pretend to be somewhere else. It must be empty with ProxyModeEnum::NONE, and can't be with any other mode.
     *
     * @param EmailSettings|null $emailSettings - how to send email, or null if the site can't, in which case
     * administrators can't reset a forgotten password by email.
     *
     * @throws RuntimeException - if a database setting is empty, the port isn't one, or the trusted proxies don't suit
     * the proxy mode.
     */
    public function __construct(
        EnvironmentEnum $environment,
        string $dbHost,
        int $dbPort,
        string $dbName,
        string $dbUser,
        string $dbPassword,
        ProxyModeEnum $proxyMode,
        IpRangeCollection $trustedProxies,
        ?EmailSettings $emailSettings
    )
    {
        $databaseSettings = [
            "DB_HOST" => $dbHost,
            "DB_NAME" => $dbName,
            "DB_USER" => $dbUser,
            "DB_PASSWORD" => $dbPassword,
        ];

        foreach ($databaseSettings as $name => $value)
        {
            if (trim($value) === "")
            {
                throw new RuntimeException("The {$name} setting mustn't be empty.");
            }
        }

        if ($dbPort < 1 || $dbPort > 65535)
        {
            throw new RuntimeException("DB_PORT must be a port, from 1 to 65535, not {$dbPort}.");
        }

        $hasTrustedProxies = (count($trustedProxies) > 0);

        if ($proxyMode === ProxyModeEnum::NONE && $hasTrustedProxies)
        {
            $message = "TRUSTED_PROXIES has no effect when PROXY_MODE is \"none\", so set PROXY_MODE or remove it.";
            throw new RuntimeException($message);
        }

        # Otherwise the header would be believed from anyone who can connect, who could claim any address.
        if ($proxyMode !== ProxyModeEnum::NONE && !$hasTrustedProxies)
        {
            $message = "PROXY_MODE is \"{$proxyMode->value}\", so TRUSTED_PROXIES must list the proxies to believe.";
            throw new RuntimeException($message);
        }

        $this->m_environment = $environment;
        $this->m_dbHost = $dbHost;
        $this->m_dbPort = $dbPort;
        $this->m_dbName = $dbName;
        $this->m_dbUser = $dbUser;
        $this->m_dbPassword = $dbPassword;
        $this->m_proxyMode = $proxyMode;
        $this->m_trustedProxies = $trustedProxies;
        $this->m_emailSettings = $emailSettings;
    }


    /**
     * Read the settings from the environment that bootstrap.php loaded from the .env file.
     * @throws RuntimeException - if a setting is missing or invalid, naming it (but never showing a secret's value).
     */
    public static function createFromEnvironment() : self
    {
        $environmentValue = self::readRequired("ENVIRONMENT");
        $environment = EnvironmentEnum::tryFrom($environmentValue);

        if ($environment === null)
        {
            $validValues = implode("\", \"", array_column(EnvironmentEnum::cases(), "value"));
            $message = "ENVIRONMENT must be \"{$validValues}\", not " . json_encode($environmentValue) . ".";
            throw new RuntimeException($message);
        }

        return new self(
            $environment,
            self::readRequired("DB_HOST"),
            self::readPort(),
            self::readRequired("DB_NAME"),
            self::readRequired("DB_USER"),
            self::readRequired("DB_PASSWORD"),
            self::readProxyMode(),
            self::readTrustedProxies(),
            self::readEmailSettings()
        );
    }


    /**
     * Whether the site can send email, so administrators can reset a forgotten password.
     */
    public function hasEmailSettings() : bool
    {
        return ($this->m_emailSettings !== null);
    }


    /**
     * How the site sends email.
     * @throws LogicException - if it can't, which hasEmailSettings() should have been asked first.
     */
    public function getEmailSettings() : EmailSettings
    {
        if ($this->m_emailSettings === null)
        {
            throw new LogicException("Sending email isn't set up, as SMTP_HOST isn't set.");
        }

        return $this->m_emailSettings;
    }


    /**
     * @throws RuntimeException - if the setting isn't set.
     */
    private static function readRequired(string $name) : string
    {
        $value = $_ENV[$name] ?? null;

        if (!is_string($value))
        {
            throw new RuntimeException("Missing the required setting {$name}.");
        }

        return $value;
    }


    /**
     * Read DB_PORT, which is optional, and PostgreSQL's 5432 when it's missing or empty.
     * @throws RuntimeException - if it isn't a whole number.
     */
    private static function readPort() : int
    {
        $value = $_ENV["DB_PORT"] ?? "";
        $portValue = trim(is_string($value) ? $value : "");

        if ($portValue === "")
        {
            $port = 5432;
        }
        elseif (ctype_digit($portValue))
        {
            $port = (int) $portValue;
        }
        else
        {
            throw new RuntimeException("DB_PORT must be a whole number, not " . json_encode($portValue) . ".");
        }

        return $port;
    }


    /**
     * Read PROXY_MODE: "none", "normal" or "cloudflare". It's optional, and "none" when it's missing or empty.
     * @throws RuntimeException - if it isn't one of the modes.
     */
    private static function readProxyMode() : ProxyModeEnum
    {
        $value = $_ENV["PROXY_MODE"] ?? "";
        $modeValue = strtolower(trim(is_string($value) ? $value : ""));

        if ($modeValue === "")
        {
            $mode = ProxyModeEnum::NONE;
        }
        else
        {
            $mode = ProxyModeEnum::tryFrom($modeValue);
        }

        if ($mode === null)
        {
            $validModes = implode("\", \"", array_column(ProxyModeEnum::cases(), "value"));
            $message = "PROXY_MODE must be \"{$validModes}\", not " . json_encode($modeValue) . ".";
            throw new RuntimeException($message);
        }

        return $mode;
    }


    /**
     * Read TRUSTED_PROXIES: the reverse proxies in front of the site, as addresses or CIDR ranges separated by commas
     * (e.g. "10.64.0.1, 2001:db8::/32"). It's optional, and none are trusted when it's missing or empty.
     *
     * @throws RuntimeException - if one isn't an address or a range, saying which.
     */
    private static function readTrustedProxies() : IpRangeCollection
    {
        $value = $_ENV["TRUSTED_PROXIES"] ?? "";
        $ranges = [];

        foreach (explode(",", is_string($value) ? $value : "") as $part)
        {
            if (trim($part) !== "")
            {
                try
                {
                    $ranges[] = IpRange::createFromString($part);
                }
                catch (InvalidArgumentException $exception)
                {
                    throw new RuntimeException("TRUSTED_PROXIES: {$exception->getMessage()}", 0, $exception);
                }
            }
        }

        return new IpRangeCollection(...$ranges);
    }


    /**
     * Read the email settings, which are only needed when SMTP_HOST is set. Then SMTP_USER, SMTP_PASSWORD,
     * EMAIL_FROM_ADDRESS and SITE_URL are needed too, while SMTP_PORT is 587, SMTP_SECURITY "tls" and EMAIL_FROM_NAME
     * "TLS Certificate Manager" if they're left out. An empty setting is the same as one that isn't set.
     *
     * @return EmailSettings|null - the settings, or null if SMTP_HOST isn't set.
     *
     * @throws RuntimeException - if a setting is missing or invalid, or is set without SMTP_HOST, so it would do
     * nothing.
     */
    private static function readEmailSettings() : ?EmailSettings
    {
        $smtpHost = self::readOptional("SMTP_HOST");

        if ($smtpHost === "")
        {
            $settings = null;

            foreach (self::EMAIL_SETTING_NAMES as $name)
            {
                if (self::readOptional($name) !== "")
                {
                    $message = "{$name} has no effect without SMTP_HOST, so set SMTP_HOST or remove it.";
                    throw new RuntimeException($message);
                }
            }
        }
        else
        {
            $portValue = self::readOptional("SMTP_PORT");

            if ($portValue !== "" && !ctype_digit($portValue))
            {
                throw new RuntimeException("SMTP_PORT must be a whole number, not " . json_encode($portValue) . ".");
            }

            $securityValue = strtolower(self::readOptional("SMTP_SECURITY"));
            $security = ($securityValue === "") ? SecurityProtocol::TLS : SecurityProtocol::tryFrom($securityValue);

            if ($security === null)
            {
                $validValues = implode("\", \"", array_column(SecurityProtocol::cases(), "value"));
                $message = "SMTP_SECURITY must be \"{$validValues}\", not " . json_encode($securityValue) . ".";
                throw new RuntimeException($message);
            }

            try
            {
                $fromAddress = new EmailAddress(self::readRequired("EMAIL_FROM_ADDRESS"));
            }
            catch (InvalidArgumentException $exception)
            {
                throw new RuntimeException("EMAIL_FROM_ADDRESS: {$exception->getMessage()}", 0, $exception);
            }

            $fromName = self::readOptional("EMAIL_FROM_NAME");

            try
            {
                $settings = new EmailSettings(
                    $smtpHost,
                    ($portValue === "") ? 587 : (int) $portValue,
                    self::readRequired("SMTP_USER"),
                    self::readRequired("SMTP_PASSWORD"),
                    $security,
                    $fromAddress,
                    ($fromName === "") ? "TLS Certificate Manager" : $fromName,
                    self::readRequired("SITE_URL")
                );
            }
            catch (InvalidArgumentException $exception)
            {
                throw new RuntimeException($exception->getMessage(), 0, $exception);
            }
        }

        return $settings;
    }


    /**
     * Read a setting that may be left out, with the spaces around it removed: "" if it isn't set.
     */
    private static function readOptional(string $name) : string
    {
        $value = $_ENV[$name] ?? "";
        return trim(is_string($value) ? $value : "");
    }


    # Accessors
    public function getEnvironment() : EnvironmentEnum { return $this->m_environment; }
    public function getDbHost() : string { return $this->m_dbHost; }
    public function getDbPort() : int { return $this->m_dbPort; }
    public function getDbName() : string { return $this->m_dbName; }
    public function getDbUser() : string { return $this->m_dbUser; }
    public function getDbPassword() : string { return $this->m_dbPassword; }
    public function getProxyMode() : ProxyModeEnum { return $this->m_proxyMode; }
    public function getTrustedProxies() : IpRangeCollection { return $this->m_trustedProxies; }
}
