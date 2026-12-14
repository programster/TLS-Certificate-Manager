<?php

/*
 * The sections of the web interface, each with its path, name, icon and description, which the sidebar and the
 * dashboard both list from here.
 */

enum SiteSection : string
{
    case DASHBOARD = "/";
    case CERTIFICATES = "/certificates";
    case TOKENS = "/tokens";
    case ADMINS = "/admins";
    case SETTINGS = "/settings";
    case LOGS = "/logs";


    /**
     * Find the section a page is in, from its path, e.g. "/tokens/new" is in TOKENS.
     * @return SiteSection|null - the section, or null if the path isn't in any (e.g. an error page's).
     */
    public static function createFromPath(string $path) : ?self
    {
        $found = null;

        foreach (self::cases() as $section)
        {
            $isInSection = (
                   $path === $section->value
                || ($section !== self::DASHBOARD && str_starts_with($path, $section->value . "/"))
            );

            if ($found === null && $isInSection)
            {
                $found = $section;
            }
        }

        return $found;
    }


    public function getPath() : string
    {
        return $this->value;
    }


    public function getLabel() : string
    {
        return match ($this) {
            self::DASHBOARD => "Dashboard",
            self::CERTIFICATES => "Certificates",
            self::TOKENS => "Auth tokens",
            self::ADMINS => "Administrators",
            self::SETTINGS => "Settings",
            self::LOGS => "Logs",
        };
    }


    /**
     * What the section is for, in a sentence.
     */
    public function getDescription() : string
    {
        return match ($this) {
            self::DASHBOARD => "Which certificates need attention, at a glance.",
            self::CERTIFICATES => "The certificate bundles, to add, renew, inspect and share with tokens.",
            self::TOKENS => "The auth tokens services use to fetch certificates, to create and revoke.",
            self::ADMINS => "Who can sign in to this web interface.",
            self::SETTINGS => "How the site sends email, for password reset links.",
            self::LOGS => "What the site has logged, such as errors, changes and revoked tokens.",
        };
    }


    /**
     * The section's icon, as the path data of a 24 by 24 SVG, drawn with lines rather than fills.
     */
    public function getIconPathData() : string
    {
        return match ($this) {
            self::DASHBOARD => "M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z",
            self::CERTIFICATES => "M7 11V8a5 5 0 0 1 10 0v3M5 11h14v10H5zM12 15v2",
            self::TOKENS => "M15 7a4 4 0 1 1-3.9 4.9L4 19v2h3v-2h2v-2h2l1.1-1.1A4 4 0 0 1 15 7zM16 10v.01",
            self::ADMINS => "M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0",
            self::SETTINGS => "M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6",
            self::LOGS => "M6 3h9l5 5v13H6zM14 3v6h6M9 13h7M9 17h7",
        };
    }
}
