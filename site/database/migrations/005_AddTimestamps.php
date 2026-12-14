<?php

/*
 * Adds when each auth token was created and last used, and when each certificate bundle was created and last updated,
 * for the web interface. They're UTC Unix timestamps. Rows that already exist are given the time of the migration, as
 * when they were really created wasn't recorded. A token that hasn't been used since has no "last used".
 */

use PgSql\Connection;
use Programster\PgsqlMigrations\MigrationInterface;

class AddTimestamps implements MigrationInterface
{
    public function up(Connection $connectionResource) : void
    {
        $now = 'CAST(EXTRACT(EPOCH FROM NOW()) AS bigint)';

        $queries = [
            "ALTER TABLE \"auth_token\" ADD COLUMN \"created_at\" bigint NOT NULL DEFAULT {$now}",
            'ALTER TABLE "auth_token" ALTER COLUMN "created_at" DROP DEFAULT',
            'ALTER TABLE "auth_token" ADD COLUMN "last_used_at" bigint NULL',
            "ALTER TABLE \"certificate_bundle\" ADD COLUMN \"created_at\" bigint NOT NULL DEFAULT {$now}",
            'ALTER TABLE "certificate_bundle" ALTER COLUMN "created_at" DROP DEFAULT',
            "ALTER TABLE \"certificate_bundle\" ADD COLUMN \"updated_at\" bigint NOT NULL DEFAULT {$now}",
            'ALTER TABLE "certificate_bundle" ALTER COLUMN "updated_at" DROP DEFAULT',
        ];

        self::runQueries($connectionResource, ...$queries);
    }


    public function down(Connection $connectionResource) : void
    {
        $queries = [
            'ALTER TABLE "auth_token" DROP COLUMN "created_at", DROP COLUMN "last_used_at"',
            'ALTER TABLE "certificate_bundle" DROP COLUMN "created_at", DROP COLUMN "updated_at"',
        ];

        self::runQueries($connectionResource, ...$queries);
    }


    /**
     * @throws RuntimeException - if a query fails, saying why.
     */
    private static function runQueries(Connection $connectionResource, string ...$queries) : void
    {
        foreach ($queries as $query)
        {
            if (pg_query($connectionResource, $query) === false)
            {
                throw new RuntimeException("Failed to change the timestamps: " . pg_last_error($connectionResource));
            }
        }
    }
}
