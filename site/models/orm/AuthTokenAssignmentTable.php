<?php

/*
 * The auth_token_assignment table: which certificate bundles each reader and certificate creator token may use.
 * Admin and full read tokens can use every bundle, so they're never assigned any.
 */

use Programster\PgsqlLib\PgSqlConnection;
use Programster\PgsqlObjects\AbstractUuidTable;
use Programster\PgsqlObjects\CacheMode;

/**
 * @extends AbstractUuidTable<AuthTokenAssignmentRecord>
 */
final class AuthTokenAssignmentTable extends AbstractUuidTable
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
        return AuthTokenAssignmentRecord::class;
    }


    public function getTableName() : string
    {
        return "auth_token_assignment";
    }


    /**
     * Whether a token has been assigned a bundle.
     */
    public function isAssigned(string $tokenId, string $bundleId) : bool
    {
        $pairs = ['auth_token_id' => $tokenId, 'certificate_bundle_id' => $bundleId];
        return (count($this->loadWhereAnd($pairs, CacheMode::IGNORE_CACHE)) > 0);
    }


    /**
     * Take a bundle away from a token, if it had been assigned it.
     * @return bool - whether it had been.
     */
    public function unassign(string $tokenId, string $bundleId) : bool
    {
        $query =
            "DELETE FROM {$this->getEscapedQualifiedTableName()} "
            . "WHERE \"auth_token_id\" = \$1 AND \"certificate_bundle_id\" = \$2";

        return ($this->getDb()->query($query, [$tokenId, $bundleId])->getAffectedRowCount() > 0);
    }
}
