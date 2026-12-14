<?php

/*
 * The HTML shell for the pages seen without signing in (the sign-in page, and errors): the <head>, and the page in the
 * middle of the screen, without the sidebar, whose sections can't be opened yet.
 */

use Programster\AbstractView\AbstractView;

final class ViewSignedOutShell extends AbstractView
{
    private readonly AbstractView $m_page;
    private readonly string $m_title;


    /**
     * @param AbstractView $page - the page to put in the shell.
     * @param string $title - the page's title, for the browser tab.
     */
    public function __construct(AbstractView $page, string $title)
    {
        $this->m_page = $page;
        $this->m_title = $title;
    }


    protected function renderContent() : void
    {
        $title = htmlspecialchars("{$this->m_title} - TLS Certificate Manager");
        $theme = ThemePreference::loadFromCookie();
?>
<!DOCTYPE html>
<html lang="en-GB"<?= $theme->getHtmlAttribute(); ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="<?= $theme->getColorScheme(); ?>">
    <meta name="robots" content="noindex">
    <title><?= $title; ?></title>
    <link rel="stylesheet" href="/css/site.css">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
</head>
<body>
    <main class="signed-out">
        <div class="signed-out-theme-toggle"><?= new ViewThemeTogglePartial(); ?></div>
        <div class="sign-in">
            <?= $this->m_page; ?>
        </div>
    </main>
</body>
</html>
<?php
    }
}
