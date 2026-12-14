<?php

/*
 * Brings the database's tables up to date, by running the migrations in database/migrations that haven't been run yet.
 * docker/startup.sh runs it each time the container starts.
 */

use Programster\PgsqlMigrations\MigrationManager;

require_once(__DIR__ . '/../bootstrap.php');

$migrationManager = new MigrationManager(__DIR__ . '/../database/migrations', SiteSpecific::getDb()->getResource());
$migrationManager->migrate();
