<?php

/*
 * The certificate_bundle table: each bundle is a certificate, its chain, and its private key, for one name, e.g. a
 * domain and its subdomains.
 */

use Programster\PgsqlLib\PgSqlConnection;
use Programster\PgsqlObjects\AbstractUuidTable;
use Programster\PgsqlObjects\CacheMode;
use Programster\PgsqlObjects\RecordCollection;
use Programster\PgsqlObjects\SortBy;
use Programster\PgsqlObjects\SortOrder;

/**
 * @extends AbstractUuidTable<CertificateBundleRecord>
 */
final class CertificateBundleTable extends AbstractUuidTable
{
    public function getDb() : PgSqlConnection
    {
        return SiteSpecific::getDb();
    }


    public function getFieldsThatAllowNull() : array
    {
        return [];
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
        return CertificateBundleRecord::class;
    }


    public function getTableName() : string
    {
        return "certificate_bundle";
    }


    /**
     * Load every bundle, by name.
     * @return RecordCollection<CertificateBundleRecord>
     */
    public function loadAllByName() : RecordCollection
    {
        return $this->loadAll(CacheMode::IGNORE_CACHE, new SortBy("name", SortOrder::ASC));
    }


    /**
     * Load every bundle, by name, with what its certificate says, for the web interface's lists.
     */
    public function loadAllOverviews() : BundleOverviewCollection
    {
        $overviews = [];

        foreach ($this->loadAllByName() as $bundle)
        {
            $overviews[] = BundleOverview::createForBundle($bundle);
        }

        return new BundleOverviewCollection(...$overviews);
    }


    /**
     * Load the bundles an API caller may read: every bundle for admin and full read tokens, and only the ones it's
     * been assigned for the others.
     *
     * @return RecordCollection<CertificateBundleRecord>
     */
    public function loadReadableBy(ApiCaller $caller) : RecordCollection
    {
        $level = $caller->getLevel();

        if ($level === AuthTokenLevel::ADMIN || $level === AuthTokenLevel::FULL_READ)
        {
            $bundles = $this->loadAllByName();
        }
        else
        {
            $bundles = $this->loadAssignedToToken($caller->getTokenId());
        }

        return $bundles;
    }


    /**
     * Load the bundles an auth token has been assigned, by name.
     * @return RecordCollection<CertificateBundleRecord>
     */
    public function loadAssignedToToken(string $tokenId) : RecordCollection
    {
        $query =
            "SELECT * FROM {$this->getEscapedQualifiedTableName()} "
            . "WHERE \"id\" IN (SELECT \"certificate_bundle_id\" FROM "
            . AuthTokenAssignmentTable::getInstance()->getEscapedQualifiedTableName()
            . " WHERE \"auth_token_id\" = \$1) ORDER BY \"name\"";

        return $this->convertPgResultToObjects($this->getDb()->query($query, [$tokenId]), CacheMode::IGNORE_CACHE);
    }
}
