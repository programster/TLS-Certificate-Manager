<?php

/*
 * The secrets in password reset links (see PasswordResetController). Each is 32 random bytes, so it can't be guessed,
 * and only its SHA-256 hash is kept, so a copy of the database can't be used to reset a password. A fast hash is enough
 * for a secret that random, and means one can be looked up by its hash. A link works once, for LIFETIME_SECONDS, and
 * all of an administrator's links stop working when their password or email address changes.
 */

use Programster\PgsqlLib\PgSqlConnection;

final readonly class PasswordResetTokens
{
    # How long a link works for, and how that's described to people, which must be changed with it.
    public const int LIFETIME_SECONDS = 3600;
    public const string LIFETIME_DESCRIPTION = "an hour";

    # The most links an administrator can be sent in LIFETIME_SECONDS, so nobody can fill their inbox with them.
    public const int MAX_PER_ADMIN = 3;

    private PgSqlConnection $m_db;


    public function __construct(PgSqlConnection $db)
    {
        $this->m_db = $db;
    }


    public static function create() : self
    {
        return new self(SiteSpecific::getDb());
    }


    /**
     * Make a new link's secret for an administrator, and keep its hash. Expired ones are deleted first.
     * @return string - the secret, for the link, which can't be got again.
     * @throws ExceptionTooManyResetLinks - if they've been sent MAX_PER_ADMIN links that haven't expired yet.
     */
    public function createSecretFor(AdminAccountRecord $admin, int $now) : string
    {
        $this->m_db->query('DELETE FROM "password_reset_token" WHERE "expires_at" <= $1', [$now]);
        $countQuery = 'SELECT COUNT(*) AS "num_tokens" FROM "password_reset_token" WHERE "admin_id" = $1';
        $rows = $this->m_db->query($countQuery, [(string) $admin->getId()])->getRows();

        if ((int) ($rows[0]['num_tokens'] ?? 0) >= self::MAX_PER_ADMIN)
        {
            throw new ExceptionTooManyResetLinks();
        }

        $secret = bin2hex(random_bytes(32));

        $insert =
            'INSERT INTO "password_reset_token" ("token_hash", "admin_id", "created_at", "expires_at") '
            . 'VALUES ($1, $2, $3, $4)';

        $params = [self::hash($secret), (string) $admin->getId(), $now, $now + self::LIFETIME_SECONDS];
        $this->m_db->query($insert, $params);
        return $secret;
    }


    /**
     * Load the administrator a link's secret is for, without using it up.
     * @throws ExceptionInvalidResetLink - if it isn't one, has been used, or has expired.
     */
    public function loadAdminUsing(string $secret, int $now) : AdminAccountRecord
    {
        $query = 'SELECT "admin_id" FROM "password_reset_token" WHERE "token_hash" = $1 AND "expires_at" > $2';
        $rows = $this->m_db->query($query, [self::hash($secret), $now])->getRows();
        $adminId = $rows[0]['admin_id'] ?? null;

        if (!is_string($adminId))
        {
            throw new ExceptionInvalidResetLink();
        }

        return AdminAccountTable::getInstance()->load($adminId);
    }


    /**
     * Stop every link sent to an administrator from working, e.g. once one has been used.
     */
    public function deleteAllFor(AdminAccountRecord $admin) : void
    {
        $this->m_db->query('DELETE FROM "password_reset_token" WHERE "admin_id" = $1', [(string) $admin->getId()]);
    }


    private static function hash(string $secret) : string
    {
        return hash('sha256', $secret);
    }
}
