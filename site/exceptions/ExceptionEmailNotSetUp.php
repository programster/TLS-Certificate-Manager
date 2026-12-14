<?php

/*
 * The site has no email settings, on the Settings page or in the environment, so it can't send email (see SiteEmail).
 */

final class ExceptionEmailNotSetUp extends Exception
{
    public function __construct()
    {
        parent::__construct("The site isn't set up to send email. Set up its email on the Settings page.");
    }
}
