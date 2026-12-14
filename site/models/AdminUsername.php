<?php

/*
 * An administrator's username: lowercase letters, digits, dots, underscores and hyphens, starting with a letter or
 * digit, and at most 64 characters, e.g. "stuart" or "ops.team". It's checked when it's created, so an invalid one
 * never exists. The admin_account table checks the same rule.
 */

final readonly class AdminUsername
{
    private const string PATTERN = '/^[a-z0-9][a-z0-9._-]{0,63}$/D';

    private string $m_username;


    /**
     * @param string $username - the username. Upper case letters are taken as lower case, and spaces around it are
     * removed, so "Stuart " is "stuart".
     *
     * @throws InvalidArgumentException - if it isn't a valid username, saying why.
     */
    public function __construct(string $username)
    {
        $normalised = strtolower(trim($username));

        if (preg_match(self::PATTERN, $normalised) !== 1)
        {
            $message =
                "A username must be 1 to 64 lowercase letters, digits, dots, underscores or hyphens, starting with a "
                . "letter or digit, not " . json_encode($username) . ".";

            throw new InvalidArgumentException($message);
        }

        $this->m_username = $normalised;
    }


    public function toString() : string
    {
        return $this->m_username;
    }
}
