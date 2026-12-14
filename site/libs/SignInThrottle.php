<?php

/*
 * Limits how many failed sign-ins each address can make: after MAX_FAILURES in WINDOW_SECONDS, the address must wait
 * until the oldest of them is WINDOW_SECONDS old, so passwords can't be guessed quickly.
 *
 * Behind a reverse proxy that isn't in TRUSTED_PROXIES, every request seems to come from the proxy, so the limit
 * applies to everyone together: someone guessing would then make the administrators wait too, but still couldn't guess.
 */

use Programster\PgsqlLib\PgSqlConnection;

final readonly class SignInThrottle
{
    public const int MAX_FAILURES = 5;
    public const int WINDOW_SECONDS = 900;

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
     * How long an address must wait before it may try again, in seconds: 0 if it may try now.
     */
    public function fetchWaitSeconds(ClientIpAddress $ipAddress, int $now) : int
    {
        $query =
            'SELECT COUNT(*) AS "num_failures", MIN("failed_at") AS "oldest" FROM "sign_in_failure" '
            . 'WHERE "ip_address" = $1 AND "failed_at" > $2';

        $rows = $this->m_db->query($query, [$ipAddress->toString(), $now - self::WINDOW_SECONDS])->getRows();
        $numFailures = (int) ($rows[0]['num_failures'] ?? 0);
        $oldest = (int) ($rows[0]['oldest'] ?? $now);
        return ($numFailures >= self::MAX_FAILURES) ? max($oldest + self::WINDOW_SECONDS - $now, 1) : 0;
    }


    /**
     * Record a failed sign-in from an address, and forget those too old to count, so the table stays small.
     */
    public function recordFailure(ClientIpAddress $ipAddress, int $now) : void
    {
        $insert = 'INSERT INTO "sign_in_failure" ("ip_address", "failed_at") VALUES ($1, $2)';
        $this->m_db->query($insert, [$ipAddress->toString(), $now]);
        $this->m_db->query('DELETE FROM "sign_in_failure" WHERE "failed_at" < $1', [$now - self::WINDOW_SECONDS]);
    }
}
