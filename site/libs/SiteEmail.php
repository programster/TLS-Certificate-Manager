<?php

/*
 * The email settings the site uses: those saved on the Settings page (see EmailSettingsStore), which override any in
 * the environment (see Config), or else the environment's.
 */

final class SiteEmail
{
    /**
     * Where the settings the site uses come from. It queries the database.
     */
    public static function loadSource() : EmailSettingsSourceEnum
    {
        $source = EmailSettingsSourceEnum::NONE;

        if (EmailSettingsStore::create()->hasSettings())
        {
            $source = EmailSettingsSourceEnum::WEB_INTERFACE;
        }
        elseif (SiteSpecific::getConfig()->hasEmailSettings())
        {
            $source = EmailSettingsSourceEnum::ENVIRONMENT;
        }

        return $source;
    }


    /**
     * Whether the site can send email, so administrators can reset a forgotten password. It queries the database.
     */
    public static function isSetUp() : bool
    {
        return (self::loadSource() !== EmailSettingsSourceEnum::NONE);
    }


    /**
     * The settings the site sends email with. It queries the database.
     * @throws ExceptionEmailNotSetUp - if there are none.
     */
    public static function loadSettings() : EmailSettings
    {
        $store = EmailSettingsStore::create();
        $config = SiteSpecific::getConfig();

        if ($store->hasSettings())
        {
            $settings = $store->loadSettings();
        }
        elseif ($config->hasEmailSettings())
        {
            $settings = $config->getEmailSettings();
        }
        else
        {
            throw new ExceptionEmailNotSetUp();
        }

        return $settings;
    }
}
