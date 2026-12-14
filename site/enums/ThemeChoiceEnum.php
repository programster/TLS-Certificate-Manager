<?php

/*
 * Which colours someone has chosen for the site with the theme toggle (see ThemePreference), or none, in which case
 * the pages follow the browser's own light or dark setting. The values are the theme cookie's, and the <html>
 * element's data-theme attribute's, which site.css and ThemeToggle.ts read.
 */

enum ThemeChoiceEnum : string
{
    case BROWSER = "";
    case DARK = "dark";
    case LIGHT = "light";


    /**
     * Create the choice from the theme cookie's value, which anyone can change, so anything else is BROWSER.
     * @param mixed $value - the cookie's value, or null if there's none.
     */
    public static function createFromCookieValue(mixed $value) : self
    {
        $choice = self::BROWSER;

        if (is_string($value))
        {
            $choice = self::tryFrom($value) ?? self::BROWSER;
        }

        return $choice;
    }


    /**
     * The <html> element's data-theme attribute for the choice, with a space before it, or nothing for BROWSER.
     */
    public function getHtmlAttribute() : string
    {
        return ($this === self::BROWSER) ? "" : ' data-theme="' . $this->value . '"';
    }


    /**
     * The color-scheme meta tag's content: the theme chosen, or both, for the browser to choose between.
     */
    public function getColorScheme() : string
    {
        return ($this === self::BROWSER) ? "light dark" : $this->value;
    }
}
