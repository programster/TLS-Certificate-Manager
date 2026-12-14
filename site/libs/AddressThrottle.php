<?php

/*
 * Limits how often each address can do something (see ThrottledActionEnum): after its maximum number of attempts in
 * its window, the address must wait until the oldest of them is out of the window, e.g. so passwords can't be guessed
 * quickly.
 *
 * Behind a reverse proxy that isn't in TRUSTED_PROXIES, every request seems to come from the proxy, so the limit
 * applies to everyone together: someone guessing would then make the administrators wait too, but still couldn't guess.
 */

use Programster\PgsqlLib\PgSqlConnection;

final readonly class AddressThrottle
{
    private PgSqlConnection $m_db;
    private ThrottledActionEnum $m_action;


    public function __construct(PgSqlConnection $db, ThrottledActionEnum $action)
    {
        $this->m_db = $db;
        $this->m_action = $action;
    }


    public static function create(ThrottledActionEnum $action) : self
    {
        return new self(SiteSpecific::getDb(), $action);
    }


    /**
     * How long an address must wait before it may try again, in seconds: 0 if it may try now.
     */
    public function fetchWaitSeconds(ClientIpAddress $ipAddress, int $now) : int
    {
        $windowSeconds = $this->m_action->getWindowSeconds();

        $query =
            'SELECT COUNT(*) AS "num_attempts", MIN("attempted_at") AS "oldest" FROM "throttled_attempt" '
            . 'WHERE "action" = $1 AND "ip_address" = $2 AND "attempted_at" > $3';

        $params = [$this->m_action->value, $ipAddress->toString(), $now - $windowSeconds];
        $rows = $this->m_db->query($query, $params)->getRows();
        $numAttempts = (int) ($rows[0]['num_attempts'] ?? 0);
        $oldest = (int) ($rows[0]['oldest'] ?? $now);
        $isOverLimit = ($numAttempts >= $this->m_action->getMaxAttempts());
        return $isOverLimit ? max($oldest + $windowSeconds - $now, 1) : 0;
    }


    /**
     * Record an attempt from an address, and forget those too old to count, so the table stays small.
     */
    public function recordAttempt(ClientIpAddress $ipAddress, int $now) : void
    {
        $insert = 'INSERT INTO "throttled_attempt" ("action", "ip_address", "attempted_at") VALUES ($1, $2, $3)';
        $this->m_db->query($insert, [$this->m_action->value, $ipAddress->toString(), $now]);

        # Every action's, by the longest window, so one action's old attempts don't wait for that action to happen.
        $longestWindow = max(array_map(self::getWindowSeconds(...), ThrottledActionEnum::cases()));
        $this->m_db->query('DELETE FROM "throttled_attempt" WHERE "attempted_at" < $1', [$now - $longestWindow]);
    }


    /**
     * Describe how long to wait, for a message, e.g. "3 minutes".
     */
    public static function describeWait(int $waitSeconds) : string
    {
        $minutes = (int) ceil($waitSeconds / 60);
        $unit = ($minutes === 1) ? "minute" : "minutes";
        return "{$minutes} {$unit}";
    }


    private static function getWindowSeconds(ThrottledActionEnum $action) : int
    {
        return $action->getWindowSeconds();
    }
}
