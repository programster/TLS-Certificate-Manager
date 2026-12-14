<?php

/*
 * Adds what resetting a forgotten password by email needs:
 *
 * - admin_account.email: the address an administrator's password reset links are sent to, if they've given one. No two
 *   administrators can have the same one, whatever its case.
 * - admin_account.password_changed_at: when their password last changed, so signing in before then no longer counts
 *   (see RequireSignInMiddleware). It starts as when the account was created.
 * - password_reset_token: a SHA-256 hash of each emailed link's secret (never the secret), the administrator it's for,
 *   and when it expires. A link is deleted when it's used, or once it has expired.
 * - email_settings: how the site sends email, set on the web interface's Settings page, which overrides any set in the
 *   environment (see SiteEmail). It has one row at most, and none until they're set. The SMTP
 *   password is kept as it is, as it has to be sent to the SMTP server.
 * - throttled_attempt: sign_in_failure renamed, with an "action" column, so it can also count the reset emails asked
 *   for from each address (see AddressThrottle and ThrottledActionEnum).
 *
 * Times are UTC Unix timestamps.
 */

use PgSql\Connection;
use Programster\PgsqlMigrations\MigrationInterface;

class AddPasswordResets implements MigrationInterface
{
    public function up(Connection $connectionResource) : void
    {
        $queries = [
            'ALTER TABLE "admin_account" ADD COLUMN "email" text CHECK (length("email") <= 254)',
            'CREATE UNIQUE INDEX "admin_account_lower_email" ON "admin_account" (lower("email"))',

            'ALTER TABLE "admin_account" ADD COLUMN "password_changed_at" bigint',
            'UPDATE "admin_account" SET "password_changed_at" = "created_at"',
            'ALTER TABLE "admin_account" ALTER COLUMN "password_changed_at" SET NOT NULL',

            'CREATE TABLE "password_reset_token" (
                "token_hash" text PRIMARY KEY,
                "admin_id" uuid NOT NULL REFERENCES "admin_account" ("id") ON DELETE CASCADE,
                "created_at" bigint NOT NULL,
                "expires_at" bigint NOT NULL
            )',

            'CREATE INDEX "password_reset_token_admin_id" ON "password_reset_token" ("admin_id")',
            'CREATE INDEX "password_reset_token_expires_at" ON "password_reset_token" ("expires_at")',

            'CREATE TABLE "email_settings" (
                "id" boolean PRIMARY KEY DEFAULT true CHECK ("id"),
                "smtp_host" text NOT NULL,
                "smtp_port" integer NOT NULL CHECK ("smtp_port" BETWEEN 1 AND 65535),
                "smtp_user" text NOT NULL,
                "smtp_password" text NOT NULL,
                "smtp_security" text NOT NULL,
                "from_address" text NOT NULL,
                "from_name" text NOT NULL,
                "site_url" text NOT NULL,
                "updated_at" bigint NOT NULL
            )',

            'ALTER TABLE "sign_in_failure" RENAME TO "throttled_attempt"',
            'ALTER TABLE "throttled_attempt" RENAME COLUMN "failed_at" TO "attempted_at"',
            'ALTER TABLE "throttled_attempt" ADD COLUMN "action" text NOT NULL DEFAULT \'sign_in\'',
            'ALTER TABLE "throttled_attempt" ALTER COLUMN "action" DROP DEFAULT',
            'DROP INDEX "sign_in_failure_ip_address_failed_at"',

            'CREATE INDEX "throttled_attempt_action_ip_address_attempted_at"
                ON "throttled_attempt" ("action", "ip_address", "attempted_at")',

            'CREATE INDEX "throttled_attempt_attempted_at" ON "throttled_attempt" ("attempted_at")',
        ];

        $this->runAll($connectionResource, "add password resets", ...$queries);
    }


    public function down(Connection $connectionResource) : void
    {
        $queries = [
            'DROP INDEX "throttled_attempt_attempted_at"',
            'DROP INDEX "throttled_attempt_action_ip_address_attempted_at"',
            'DELETE FROM "throttled_attempt" WHERE "action" <> \'sign_in\'',
            'ALTER TABLE "throttled_attempt" DROP COLUMN "action"',
            'ALTER TABLE "throttled_attempt" RENAME COLUMN "attempted_at" TO "failed_at"',
            'ALTER TABLE "throttled_attempt" RENAME TO "sign_in_failure"',
            'CREATE INDEX "sign_in_failure_ip_address_failed_at" ON "sign_in_failure" ("ip_address", "failed_at")',
            'DROP TABLE "email_settings"',
            'DROP TABLE "password_reset_token"',
            'ALTER TABLE "admin_account" DROP COLUMN "password_changed_at", DROP COLUMN "email"',
        ];

        $this->runAll($connectionResource, "remove password resets", ...$queries);
    }


    /**
     * Run each query in turn, stopping at the first that fails.
     * @throws RuntimeException - if one fails.
     */
    private function runAll(Connection $connectionResource, string $description, string ...$queries) : void
    {
        foreach ($queries as $query)
        {
            if (pg_query($connectionResource, $query) === false)
            {
                throw new RuntimeException("Failed to {$description}: " . pg_last_error($connectionResource));
            }
        }
    }
}
