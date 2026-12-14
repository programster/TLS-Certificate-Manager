<?php

/*
 * Sets up everything a request or script needs: Composer's autoloader, the site's own autoloader, and the settings from
 * the .env file, which docker/startup.sh writes from the container's environment (see Config). The file is outside the
 * site's folder, so in development, where that folder is mounted from the host, the secrets aren't written into the
 * checkout. Every time is stored and worked with in UTC. Pages show them in UK time.
 */

require_once(__DIR__ . '/vendor/autoload.php');

date_default_timezone_set('UTC');

new Programster\Autoloader\Autoloader([
    __DIR__ . '/collections',
    __DIR__ . '/controllers',
    __DIR__ . '/enums',
    __DIR__ . '/exceptions',
    __DIR__ . '/libs',
    __DIR__ . '/middleware',
    __DIR__ . '/models',
    __DIR__ . '/models/orm',
    __DIR__ . '/views',
    __DIR__ . '/views/emails',
    __DIR__ . '/views/pages',
    __DIR__ . '/views/partials',
]);

$envFile = '/.env';

if (!file_exists($envFile))
{
    throw new Exception("Missing the required environment file: {$envFile}");
}

$dotEnv = new Symfony\Component\Dotenv\Dotenv();
$dotEnv->load($envFile);
