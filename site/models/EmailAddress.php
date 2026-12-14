<?php

/*
 * An email address, checked when it's created, so an invalid one can't be saved or sent to.
 */

final readonly class EmailAddress
{
    # The longest an address can be (RFC 5321's limit on a path, less its angle brackets).
    public const int MAX_LENGTH = 254;

    private string $m_address;


    /**
     * @param string $address - the address. Spaces around it are removed.
     * @throws InvalidArgumentException - if it isn't an email address, or is longer than MAX_LENGTH.
     */
    public function __construct(string $address)
    {
        $trimmed = trim($address);
        $isValid = (
               strlen($trimmed) <= self::MAX_LENGTH
            && filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false
        );

        if (!$isValid)
        {
            throw new InvalidArgumentException(json_encode($address, JSON_UNESCAPED_SLASHES) . " isn't an email address.");
        }

        $this->m_address = $trimmed;
    }


    public function toString() : string
    {
        return $this->m_address;
    }
}
