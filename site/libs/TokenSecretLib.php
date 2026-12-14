<?php

/*
 * Makes auth tokens' secrets, which start with the token's level, e.g. "reader_kU9xQ2...", so anyone looking at one
 * (e.g. in a .env file, or a leak) can tell what it can do. The level is only a label: the whole secret, level
 * included, is hashed, so changing it makes the secret wrong, and a token's rights always come from the database.
 *
 * Tokens made before these had a base64-encoded secret instead, which is still accepted (see ApiTokenAuthenticator).
 * Base64 never contains "_", so one of those can never be mistaken for one of these.
 */

final class TokenSecretLib
{
    # The characters after the level: letters and digits, so the whole secret can be selected with a double-click.
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

    # 43 of the 62 characters is 256 bits. The longest secret ("fullreader_" and these) is 54 bytes, within the 72
    # that password_hash()'s bcrypt reads.
    private const int NUM_RANDOM_CHARS = 43;


    /**
     * A new, random secret for a token of a level.
     */
    public static function generate(AuthTokenLevel $level) : string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $randomPart = "";

        for ($i = 0; $i < self::NUM_RANDOM_CHARS; $i++)
        {
            $randomPart .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $level->getSecretPrefix() . $randomPart;
    }


    /**
     * Whether a secret, as a client sent it, is in this format, rather than the older base64-encoded one.
     */
    public static function isLevelledSecret(string $secret) : bool
    {
        $isLevelled = false;

        foreach (AuthTokenLevel::cases() as $level)
        {
            $isLevelled = $isLevelled || str_starts_with($secret, $level->getSecretPrefix());
        }

        return $isLevelled;
    }
}
