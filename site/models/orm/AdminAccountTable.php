<?php

/*
 * The admin_account table: the administrators who can sign in to the web interface.
 */

use Programster\PgsqlLib\PgSqlConnection;
use Programster\PgsqlObjects\AbstractUuidTable;
use Programster\PgsqlObjects\CacheMode;
use Programster\PgsqlObjects\RecordCollection;
use Programster\PgsqlObjects\SortBy;
use Programster\PgsqlObjects\SortOrder;

/**
 * @extends AbstractUuidTable<AdminAccountRecord>
 */
final class AdminAccountTable extends AbstractUuidTable
{
    public function getDb() : PgSqlConnection
    {
        return SiteSpecific::getDb();
    }


    public function getFieldsThatAllowNull() : array
    {
        return ["email"];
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
        return AdminAccountRecord::class;
    }


    public function getTableName() : string
    {
        return "admin_account";
    }


    /**
     * Load every administrator, by username.
     * @return RecordCollection<AdminAccountRecord>
     */
    public function loadAllByUsername() : RecordCollection
    {
        return $this->loadAll(CacheMode::IGNORE_CACHE, new SortBy("username", SortOrder::ASC));
    }


    /**
     * Load the administrator a username and password belong to. A username that doesn't exist still has the password
     * checked against a hash, so it takes as long either way, and how long it takes can't reveal which usernames exist.
     *
     * @throws ExceptionWrongCredentials - if there's no such administrator, or the password is wrong.
     */
    public function loadUsingCredentials(string $username, string $password) : AdminAccountRecord
    {
        $accounts = $this->loadWhereAnd(['username' => strtolower(trim($username))], CacheMode::IGNORE_CACHE);
        $account = null;

        foreach ($accounts as $candidate)
        {
            $account = $candidate;
        }

        $hash = ($account === null) ? self::getDummyHash() : $account->getPasswordHash();
        $isPasswordCorrect = password_verify($password, $hash);

        if ($account === null || !$isPasswordCorrect)
        {
            throw new ExceptionWrongCredentials();
        }

        return $account;
    }


    /**
     * Load the administrator with an email address, whatever its case.
     * @throws ExceptionNotFound - if there isn't one.
     */
    public function loadUsingEmailAddress(EmailAddress $email) : AdminAccountRecord
    {
        $query = 'SELECT "id" FROM "admin_account" WHERE lower("email") = lower($1)';
        $rows = $this->getDb()->query($query, [$email->toString()])->getRows();
        $id = $rows[0]['id'] ?? null;

        if (!is_string($id))
        {
            throw new ExceptionNotFound("No administrator has that email address.", ErrorCodeEnum::NO_SUCH_ADMIN);
        }

        return $this->load($id);
    }


    /**
     * Whether any administrator exists yet (see scripts/create-admin.php).
     */
    public function hasAny() : bool
    {
        return (count($this->loadAll(CacheMode::IGNORE_CACHE)) > 0);
    }


    /**
     * A hash of a random password, which no attempt will match, with the same cost as a real one.
     */
    private static function getDummyHash() : string
    {
        /** @var string|null $hash */
        static $hash = null;

        if ($hash === null)
        {
            $hash = (new NewAdminPassword(bin2hex(random_bytes(16))))->getHash();
        }

        return $hash;
    }
}
