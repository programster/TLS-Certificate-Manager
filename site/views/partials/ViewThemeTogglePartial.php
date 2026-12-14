<?php

/*
 * The button that switches between the light and dark themes (see ThemeToggle.ts, which it loads): a sun in the dark
 * theme, to switch to light, and a moon in the light one, to switch to dark. Which shows is up to the stylesheet, so
 * it's right from the start, whether the theme was chosen or follows the browser.
 */

use Programster\AbstractView\AbstractView;

final class ViewThemeTogglePartial extends AbstractView
{
    protected function renderContent() : void
    {
        $cookieName = htmlspecialchars(ThemePreference::COOKIE_NAME);
?>
<button
    type="button"
    class="theme-toggle"
    data-cookie-name="<?= $cookieName; ?>"
    title="Switch between light and dark"
    aria-label="Switch between light and dark"
>
    <svg class="icon theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="4.5"/>
        <path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22"/>
        <path d="M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/>
    </svg>
    <svg class="icon theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11z"/>
    </svg>
</button>
<script type="module" src="/js/ThemeToggle.js"></script>
<?php
    }
}
