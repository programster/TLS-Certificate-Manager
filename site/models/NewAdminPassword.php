<?php

/*
 * A password chosen for an administrator, checked when it's created so a weak one is never accepted, and only ever
 * stored as a hash (Argon2id). It can't be turned back into a string, so it can't end up in a log by accident.
 */

final readonly class NewAdminPassword
{
    # The shortest a password may be. Anyone who can reach the site can try to guess it, and it guards the private
    # keys.
    public const int MIN_LENGTH = 16;

    # The longest, so hashing it can't be used to make the server do needless work.
    public const int MAX_LENGTH = 1024;

    private string $m_hash;


    /**
     * @param string $password - the password.
     * @throws InvalidArgumentException - if it's shorter than MIN_LENGTH or longer than MAX_LENGTH characters.
     */
    public function __construct(string $password)
    {
        $length = mb_strlen($password);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH)
        {
            $message = "A password must be " . self::MIN_LENGTH . " to " . self::MAX_LENGTH . " characters long.";
            throw new InvalidArgumentException($message);
        }

        $this->m_hash = password_hash($password, PASSWORD_ARGON2ID);
    }


    # Accessors
    public function getHash() : string { return $this->m_hash; }
}
