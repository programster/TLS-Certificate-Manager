<?php

/*
 * The site's shared resources, each created the first time it's needed, and reused for the rest of the request.
 */

use Programster\Log\CachingLoggerFactory;
use Programster\Log\FailoverLogger;
use Programster\Log\FileFormat;
use Programster\Log\FileLogger;
use Programster\Log\LogLevel;
use Programster\Log\MinLevelLogger;
use Programster\PgsqlLib\Exceptions\ExceptionConnectionError;
use Programster\PgsqlLib\PgSqlConnection;
use Programster\PgsqlLogger\PgSqlLogger;
use Psr\Log\LoggerInterface;

final class SiteSpecific
{
    # Where the logs go when the database can't be logged to, e.g. while it's down.
    public const string FALLBACK_LOG_FILE = "/var/log/tls-certificate-manager/app-logs.json";

    private static ?Config $s_config = null;
    private static ?PgSqlConnection $s_db = null;
    private static ?LoggerInterface $s_logger = null;


    /**
     * Get the installation's settings, which are read the first time, and kept for the rest of the request.
     * @throws RuntimeException - if a setting is missing or invalid, naming it.
     */
    public static function getConfig() : Config
    {
        if (self::$s_config === null)
        {
            self::$s_config = Config::createFromEnvironment();
        }

        return self::$s_config;
    }


    /**
     * Get the connection to the database, which is opened the first time, and kept for the rest of the request.
     * @throws ExceptionConnectionError - if it can't connect, saying why.
     */
    public static function getDb() : PgSqlConnection
    {
        if (self::$s_db === null)
        {
            self::$s_db = self::createDbConnection();
        }

        return self::$s_db;
    }


    /**
     * Get the site's logger, which is created the first time, and kept for the rest of the request. It logs to the
     * log table (shown on the Logs page), on a connection of its own, so a log written in a transaction that's rolled
     * back isn't lost with it. If the database can't be logged to, it logs to FALLBACK_LOG_FILE instead, and tries the
     * database again later. Debug logs are only kept in development.
     */
    public static function getLogger() : LoggerInterface
    {
        if (self::$s_logger === null)
        {
            $isDev = (self::getConfig()->getEnvironment() === EnvironmentEnum::DEV);
            $minimumLevel = $isDev ? LogLevel::DEBUG : LogLevel::INFO;

            $createDatabaseLogger = function () : LoggerInterface {
                return new PgSqlLogger(self::createDbConnection()->getResource());
            };

            $createFileLogger = function () : LoggerInterface {
                return new FileLogger(self::FALLBACK_LOG_FILE, fileFormat: FileFormat::JSON);
            };

            $failoverLogger = FailoverLogger::create(
                new CachingLoggerFactory($createDatabaseLogger),
                new CachingLoggerFactory($createFileLogger)
            );

            self::$s_logger = new MinLevelLogger($minimumLevel, $failoverLogger);
        }

        return self::$s_logger;
    }


    /**
     * Open a new, independent connection to the database.
     * @throws ExceptionConnectionError - if it can't connect, saying why.
     */
    private static function createDbConnection() : PgSqlConnection
    {
        $config = self::getConfig();

        return PgSqlConnection::create(
            host: $config->getDbHost(),
            dbName: $config->getDbName(),
            user: $config->getDbUser(),
            password: $config->getDbPassword(),
            forceNew: true,
            port: $config->getDbPort()
        );
    }
}
