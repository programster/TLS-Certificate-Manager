<?php

/*
 * The HTML shell that every page of the web interface is wrapped in once an administrator is signed in: the <head>,
 * the site's sidebar, the message from the last form, and the page's own content. It knows nothing about any page's
 * JavaScript, as each page includes its own entry module.
 */

use Programster\AbstractView\AbstractView;

final class ViewTemplateHtmlShell extends AbstractView
{
    private readonly AbstractView $m_page;
    private readonly string $m_title;
    private readonly string $m_currentPath;
    private readonly AdminAccountRecord $m_admin;
    private readonly FlashMessageCollection $m_flashMessages;


    /**
     * @param AbstractView $page - the page to put in the shell, e.g. a ViewDashboardPage.
     *
     * @param string $title - the page's title, for the browser tab.
     *
     * @param string $currentPath - the path of the page, e.g. "/tokens", so the sidebar can highlight its section.
     *
     * @param AdminAccountRecord $admin - the signed-in administrator.
     *
     * @param FlashMessageCollection $flashMessages - the messages to show above the page, e.g. from the last form.
     */
    public function __construct(
        AbstractView $page,
        string $title,
        string $currentPath,
        AdminAccountRecord $admin,
        FlashMessageCollection $flashMessages
    )
    {
        $this->m_page = $page;
        $this->m_title = $title;
        $this->m_currentPath = $currentPath;
        $this->m_admin = $admin;
        $this->m_flashMessages = $flashMessages;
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
    <div class="app">
        <?= new ViewSidebarPartial(SiteSection::createFromPath($this->m_currentPath), $this->m_admin); ?>
        <main class="main">
            <?php foreach ($this->m_flashMessages as $message) { ?>
                <div class="alert alert-<?= $message->getTone()->value; ?>" role="status">
                    <p><?= htmlspecialchars($message->getText()); ?></p>
                </div>
            <?php } ?>
            <?= $this->m_page; ?>
        </main>
    </div>
</body>
</html>
<?php
    }
}
