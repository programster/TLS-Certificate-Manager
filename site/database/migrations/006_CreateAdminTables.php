<?php

/*
 * Creates the tables for signing in to the web interface:
 *
 * - admin_account: the administrators, each with a username and a hash of their password (never the password).
 * - sign_in_failure: each failed sign-in, by the address it came from, so too many from one address in a while can be
 *   refused (see AddressThrottle, and migration 008, which renames it to throttled_attempt).
 *
 * Times are UTC Unix timestamps.
 */

use PgSql\Connection;
use Programster\PgsqlMigrations\MigrationInterface;

class CreateAdminTables implements MigrationInterface
{
    public function up(Connection $connectionResource) : void
    {
        $queries = [
            'CREATE TABLE "admin_account" (
                "id" uuid PRIMARY KEY,
                "username" text NOT NULL UNIQUE CHECK ("username" ~ \'^[a-z0-9][a-z0-9._-]{0,63}$\'),
                "password_hash" text NOT NULL,
                "created_at" bigint NOT NULL
            )',

            'CREATE TABLE "sign_in_failure" (
                "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                "ip_address" text NOT NULL,
                "failed_at" bigint NOT NULL
            )',

            'CREATE INDEX "sign_in_failure_ip_address_failed_at" ON "sign_in_failure" ("ip_address", "failed_at")',
        ];

        foreach ($queries as $query)
        {
            if (pg_query($connectionResource, $query) === false)
            {
                throw new RuntimeException("Failed to create the admin tables: " . pg_last_error($connectionResource));
            }
        }
    }


    public function down(Connection $connectionResource) : void
    {
        if (pg_query($connectionResource, 'DROP TABLE "sign_in_failure", "admin_account"') === false)
        {
            throw new RuntimeException("Failed to drop the admin tables: " . pg_last_error($connectionResource));
        }
    }
}
