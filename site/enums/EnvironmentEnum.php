<?php

/*
 * Which environment the site is running in, from the ENVIRONMENT setting.
 */

enum EnvironmentEnum : string
{
    case DEV = "dev";
    case STAGING = "staging";
    case PRODUCTION = "production";


    /**
     * Whether errors' details may be shown, which is only safe where nobody but developers can see them.
     */
    public function canShowErrorDetails() : bool
    {
        return ($this === self::DEV || $this === self::STAGING);
    }
}
