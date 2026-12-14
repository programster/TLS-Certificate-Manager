<?php

/*
 * Where the email settings the site uses come from (see SiteEmail): the web interface's Settings page, which overrides
 * the environment, then the environment (SMTP_HOST and the rest, in .env), or nowhere, when the site can't send email.
 */

enum EmailSettingsSourceEnum
{
    case WEB_INTERFACE;
    case ENVIRONMENT;
    case NONE;


    /**
     * Describe where they come from, for the Settings page.
     */
    public function getDescription() : string
    {
        return match ($this) {
            self::WEB_INTERFACE => "The settings below, saved here, which override any in the environment.",
            self::ENVIRONMENT => "The environment's (SMTP_HOST and the rest, in .env), as none have been saved here.",
            self::NONE => "None are set, so the site can't send email, and passwords can't be reset by email.",
        };
    }
}
