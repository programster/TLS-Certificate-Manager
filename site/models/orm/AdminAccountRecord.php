<?php

/*
 * One administrator, who can sign in to the web interface. Only a hash of their password is kept.
 */

use Programster\PgsqlObjects\AbstractRecord;
use Programster\PgsqlObjects\CacheMode;
use Programster\PgsqlObjects\TableInterface;

final class AdminAccountRecord extends AbstractRecord
{
    private string $m_username;
    private string $m_passwordHash;
    private int $m_createdAt;


    /**
     * Create an administrator, and save it.
     * @throws ExceptionConflict - if there's already an administrator with the username.
     */
    public static function createNew(AdminUsername $username, NewAdminPassword $password) : self
    {
        $table = AdminAccountTable::getInstance();
        $existing = $table->loadWhereAnd(['username' => $username->toString()], CacheMode::IGNORE_CACHE);

        if (count($existing) > 0)
        {
            $message = "There's already an administrator called \"{$username->toString()}\".";
            throw new ExceptionConflict($message, ErrorCodeEnum::ADMIN_EXISTS);
        }

        $account = self::createFromArray([
            'username' => $username->toString(),
            'password_hash' => $password->getHash(),
            'created_at' => time(),
        ]);

        $account->save();
        return $account;
    }


    /**
     * Change the administrator's password, and save it.
     */
    public function changePassword(NewAdminPassword $password) : void
    {
        $this->update(['password_hash' => $password->getHash()]);
    }


    public function getTableHandler() : TableInterface
    {
        return AdminAccountTable::getInstance();
    }


    protected function getAccessorFunctions() : array
    {
        return [
            'username' => function () : string { return $this->m_username; },
            'password_hash' => function () : string { return $this->m_passwordHash; },
            'created_at' => function () : int { return $this->m_createdAt; },
        ];
    }


    protected function getSetFunctions() : array
    {
        return [
            'username' => function (string $x) : void { $this->m_username = $x; },
            'password_hash' => function (string $x) : void { $this->m_passwordHash = $x; },
            'created_at' => function (int $x) : void { $this->m_createdAt = $x; },
        ];
    }


    # Accessors
    public function getUsername() : string { return $this->m_username; }
    public function getPasswordHash() : string { return $this->m_passwordHash; }
    public function getCreatedAt() : int { return $this->m_createdAt; }
}
