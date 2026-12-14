<?php

/*
 * One administrator, who can sign in to the web interface. Only a hash of their password is kept. They may have an
 * email address, which their password reset links are sent to (see PasswordResetController).
 */

use Programster\PgsqlObjects\AbstractRecord;
use Programster\PgsqlObjects\CacheMode;
use Programster\PgsqlObjects\TableInterface;

final class AdminAccountRecord extends AbstractRecord
{
    private string $m_username;
    private string $m_passwordHash;
    private ?string $m_email;
    private int $m_createdAt;
    private int $m_passwordChangedAt;


    /**
     * Create an administrator, and save it.
     *
     * @param AdminUsername $username - their username.
     *
     * @param NewAdminPassword $password - their password.
     *
     * @param EmailAddress|null $email - the address to send their password reset links to, or null if they don't
     * have one yet.
     *
     * @return AdminAccountRecord
     *
     * @throws ExceptionConflict - if there's already an administrator with the username or email address.
     */
    public static function createNew(AdminUsername $username, NewAdminPassword $password, ?EmailAddress $email) : self
    {
        $table = AdminAccountTable::getInstance();
        $existing = $table->loadWhereAnd(['username' => $username->toString()], CacheMode::IGNORE_CACHE);

        if (count($existing) > 0)
        {
            $message = "There's already an administrator called \"{$username->toString()}\".";
            throw new ExceptionConflict($message, ErrorCodeEnum::ADMIN_EXISTS);
        }

        if ($email !== null)
        {
            self::assertEmailAddressIsFree($email);
        }

        $now = time();

        $account = self::createFromArray([
            'username' => $username->toString(),
            'password_hash' => $password->getHash(),
            'email' => $email?->toString(),
            'created_at' => $now,
            'password_changed_at' => $now,
        ]);

        $account->save();
        return $account;
    }


    /**
     * Change the administrator's password, and save it. Their browsers that signed in before now are signed out (see
     * RequireSignInMiddleware), so whoever knew the old password is shut out, as are any password reset links they
     * hadn't used.
     */
    public function changePassword(NewAdminPassword $password) : void
    {
        $this->update(['password_hash' => $password->getHash(), 'password_changed_at' => time()]);
        PasswordResetTokens::create()->deleteAllFor($this);
    }


    /**
     * Change the address the administrator's password reset links are sent to, and save it.
     * @throws ExceptionConflict - if another administrator already has it.
     */
    public function changeEmailAddress(EmailAddress $email) : void
    {
        self::assertEmailAddressIsFree($email, $this);
        $this->update(['email' => $email->toString()]);
        PasswordResetTokens::create()->deleteAllFor($this);
    }


    /**
     * Remove the administrator's email address, so they can't reset their password by email, and save it.
     */
    public function removeEmailAddress() : void
    {
        $this->update(['email' => null]);
        PasswordResetTokens::create()->deleteAllFor($this);
    }


    public function hasEmailAddress() : bool
    {
        return ($this->m_email !== null);
    }


    /**
     * The address the administrator's password reset links are sent to.
     * @throws LogicException - if they haven't got one, which hasEmailAddress() should have been asked first.
     */
    public function getEmailAddress() : EmailAddress
    {
        if ($this->m_email === null)
        {
            throw new LogicException("The administrator {$this->m_username} has no email address.");
        }

        return new EmailAddress($this->m_email);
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
            'email' => function () : ?string { return $this->m_email; },
            'created_at' => function () : int { return $this->m_createdAt; },
            'password_changed_at' => function () : int { return $this->m_passwordChangedAt; },
        ];
    }


    protected function getSetFunctions() : array
    {
        return [
            'username' => function (string $x) : void { $this->m_username = $x; },
            'password_hash' => function (string $x) : void { $this->m_passwordHash = $x; },
            'email' => function (?string $x) : void { $this->m_email = $x; },
            'created_at' => function (int $x) : void { $this->m_createdAt = $x; },
            'password_changed_at' => function (int $x) : void { $this->m_passwordChangedAt = $x; },
        ];
    }


    /**
     * @throws ExceptionConflict - if an administrator other than $except already has the address, whatever its case.
     */
    private static function assertEmailAddressIsFree(EmailAddress $email, ?self $except = null) : void
    {
        $query = 'SELECT "id" FROM "admin_account" WHERE lower("email") = lower($1) AND "id" IS DISTINCT FROM $2::uuid';
        $exceptId = ($except === null) ? null : (string) $except->getId();
        $rows = AdminAccountTable::getInstance()->getDb()->query($query, [$email->toString(), $exceptId])->getRows();

        if (count($rows) > 0)
        {
            $message = "Another administrator already has the email address {$email->toString()}.";
            throw new ExceptionConflict($message, ErrorCodeEnum::EMAIL_ADDRESS_TAKEN);
        }
    }


    # Accessors
    public function getUsername() : string { return $this->m_username; }
    public function getPasswordHash() : string { return $this->m_passwordHash; }
    public function getCreatedAt() : int { return $this->m_createdAt; }
    public function getPasswordChangedAt() : int { return $this->m_passwordChangedAt; }
}
