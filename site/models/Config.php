<?php

/*
 * The site's settings for this installation, from the .env file that docker/startup.sh writes from the container's
 * environment (see .env.example). Each is checked as it's read, so a missing or invalid setting stops the site with a
 * message naming it, rather than failing later.
 */

final readonly class Config
{
    private EnvironmentEnum $m_environment;
    private string $m_dbHost;
    private int $m_dbPort;
    private string $m_dbName;
    private string $m_dbUser;
    private string $m_dbPassword;
    private EnvironmentAdminToken $m_adminToken;
    private ProxyModeEnum $m_proxyMode;
    private IpRangeCollection $m_trustedProxies;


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
     * @param EnvironmentAdminToken $adminToken - the admin auth token that works without being in the database.
     *
     * @param ProxyModeEnum $proxyMode - how requests reach the site, which decides which header says the address a
     * request really came from.
     *
     * @param IpRangeCollection $trustedProxies - the reverse proxies in front of the site, whose header is believed.
     * A request from anywhere else is taken to come from its own address, whatever its headers say, so a client can't
     * pretend to be somewhere else. It must be empty with ProxyModeEnum::NONE, and can't be with any other mode.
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
        EnvironmentAdminToken $adminToken,
        ProxyModeEnum $proxyMode,
        IpRangeCollection $trustedProxies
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
        $this->m_adminToken = $adminToken;
        $this->m_proxyMode = $proxyMode;
        $this->m_trustedProxies = $trustedProxies;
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

        $adminTokenHash = base64_decode(self::readRequired("ADMIN_AUTH_TOKEN_HASH"), true);

        if ($adminTokenHash === false)
        {
            throw new RuntimeException("ADMIN_AUTH_TOKEN_HASH must be base64 (see .env.example).");
        }

        return new self(
            $environment,
            self::readRequired("DB_HOST"),
            self::readPort(),
            self::readRequired("DB_NAME"),
            self::readRequired("DB_USER"),
            self::readRequired("DB_PASSWORD"),
            new EnvironmentAdminToken(self::readRequired("ADMIN_AUTH_TOKEN_ID"), $adminTokenHash),
            self::readProxyMode(),
            self::readTrustedProxies()
        );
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


    # Accessors
    public function getEnvironment() : EnvironmentEnum { return $this->m_environment; }
    public function getDbHost() : string { return $this->m_dbHost; }
    public function getDbPort() : int { return $this->m_dbPort; }
    public function getDbName() : string { return $this->m_dbName; }
    public function getDbUser() : string { return $this->m_dbUser; }
    public function getDbPassword() : string { return $this->m_dbPassword; }
    public function getAdminToken() : EnvironmentAdminToken { return $this->m_adminToken; }
    public function getProxyMode() : ProxyModeEnum { return $this->m_proxyMode; }
    public function getTrustedProxies() : IpRangeCollection { return $this->m_trustedProxies; }
}
