<?php

/*
 * The username and password given to sign in don't match an administrator. It never says which was wrong, so it can't
 * be used to find out which usernames exist.
 */

final class ExceptionWrongCredentials extends Exception
{
    public function __construct()
    {
        parent::__construct("That username and password don't match an administrator.");
    }
}
