<?php

/*
 * The auth_token table: the tokens services use to call the API. Only a hash of each token's secret is stored.
 */

use Programster\PgsqlLib\PgSqlConnection;
use Programster\PgsqlObjects\AbstractUuidTable;
use Programster\PgsqlObjects\CacheMode;
use Programster\PgsqlObjects\RecordCollection;
use Programster\PgsqlObjects\SortBy;
use Programster\PgsqlObjects\SortOrder;
use Programster\PgsqlObjects\UuidVersion;

/**
 * @extends AbstractUuidTable<AuthTokenRecord>
 */
final class AuthTokenTable extends AbstractUuidTable
{
    public function getDb() : PgSqlConnection
    {
        return SiteSpecific::getDb();
    }


    public function getFieldsThatAllowNull() : array
    {
        return ['last_used_at'];
    }


    public function getFieldsThatHaveDefaults() : array
    {
        return [];
    }


    public function getVirtualFields() : array
    {
        return [];
    }


    public function getObjectClassName() : string
    {
        return AuthTokenRecord::class;
    }


    public function getTableName() : string
    {
        return "auth_token";
    }


    /**
     * A token's ID is its username, so it's a random UUID (v4), which says nothing about when it was created.
     */
    public function getUuidVersion() : UuidVersion
    {
        return UuidVersion::V4;
    }


    /**
     * Load every token, by name.
     * @return RecordCollection<AuthTokenRecord>
     */
    public function loadAllByName() : RecordCollection
    {
        return $this->loadAll(CacheMode::IGNORE_CACHE, new SortBy("name", SortOrder::ASC));
    }


    /**
     * Load every token, by name, with how many certificate bundles each has been assigned, for the list of tokens.
     */
    public function loadAllOverviews() : TokenOverviewCollection
    {
        $query =
            'SELECT "auth_token_id", COUNT(*) AS "num_bundles" FROM '
            . AuthTokenAssignmentTable::getInstance()->getEscapedQualifiedTableName()
            . ' GROUP BY "auth_token_id"';

        $numBundles = [];

        foreach ($this->getDb()->query($query)->getRows() as $row)
        {
            $numBundles[(string) $row['auth_token_id']] = (int) $row['num_bundles'];
        }

        $overviews = [];

        foreach ($this->loadAllByName() as $token)
        {
            $overviews[] = new TokenOverview($token, $numBundles[(string) $token->getId()] ?? 0);
        }

        return new TokenOverviewCollection(...$overviews);
    }


    /**
     * Load the tokens that have been assigned a certificate bundle, by name.
     * @return RecordCollection<AuthTokenRecord>
     */
    public function loadAssignedToBundle(string $bundleId) : RecordCollection
    {
        $query =
            "SELECT {$this->getEscapedQualifiedTableName()}.* FROM {$this->getEscapedQualifiedTableName()} "
            . "WHERE \"id\" IN (SELECT \"auth_token_id\" FROM "
            . AuthTokenAssignmentTable::getInstance()->getEscapedQualifiedTableName()
            . " WHERE \"certificate_bundle_id\" = \$1) ORDER BY \"name\"";

        return $this->convertPgResultToObjects($this->getDb()->query($query, [$bundleId]), CacheMode::IGNORE_CACHE);
    }


    /**
     * Record that a token has just been used, for the web interface's "last used". It's a query of its own, rather
     * than saving the token, so it only ever changes that column.
     */
    public function recordUse(string $tokenId, int $usedAt) : void
    {
        $query = "UPDATE {$this->getEscapedQualifiedTableName()} SET \"last_used_at\" = \$1 WHERE \"id\" = \$2";
        $this->getDb()->query($query, [$usedAt, $tokenId]);
    }
}
