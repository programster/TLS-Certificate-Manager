<?php

/*
 * The things each address may only do so often (see AddressThrottle), each with how many times in how long. The values
 * are the throttled_attempt table's "action" column, so they mustn't change.
 */

enum ThrottledActionEnum : string
{
    # A failed sign-in, so passwords can't be guessed quickly.
    case SIGN_IN = "sign_in";

    # Asking for a password reset email, whether or not the address is an administrator's, so nobody can fill an
    # inbox with them, or try every address in turn.
    case PASSWORD_RESET_REQUEST = "password_reset_request";


    /**
     * How many times an address may do it in getWindowSeconds().
     */
    public function getMaxAttempts() : int
    {
        return match ($this) {
            self::SIGN_IN => 5,
            self::PASSWORD_RESET_REQUEST => 5,
        };
    }


    public function getWindowSeconds() : int
    {
        return match ($this) {
            self::SIGN_IN => 900,
            self::PASSWORD_RESET_REQUEST => 3600,
        };
    }
}
