<?php

/*
 * The light or dark theme someone has chosen with the theme toggle (see ViewThemeTogglePartial and ThemeToggle.ts),
 * which saves it in a cookie of its own, so the page is drawn in it from the start, without flashing the other one.
 * Without one, the pages follow the browser's own setting. Only the toggle writes the cookie.
 */

final class ThemePreference
{
    # The cookie's name, which ThemeToggle.ts is given from the toggle's data-cookie-name attribute.
    public const string COOKIE_NAME = "tls_certificate_manager_theme";


    /**
     * Load the choice from this request's cookie.
     *
     * The page shells read it themselves, rather than being given it, as every controller makes a shell, and the
     * choice is only about how the page looks, never about what's on it.
     */
    public static function loadFromCookie() : ThemeChoiceEnum
    {
        return ThemeChoiceEnum::createFromCookieValue($_COOKIE[self::COOKIE_NAME] ?? null);
    }
}
