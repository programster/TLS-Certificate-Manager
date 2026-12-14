<?php

/*
 * A page explaining why another page couldn't be shown, or a form couldn't be done, e.g. a certificate bundle that has
 * been deleted.
 */

use Programster\AbstractView\AbstractView;

final class ViewErrorPage extends AbstractView
{
    private readonly string $m_title;
    private readonly string $m_message;


    /**
     * @param string $title - the page's heading.
     * @param string $message - what went wrong, as plain text.
     */
    public function __construct(string $title, string $message)
    {
        $this->m_title = $title;
        $this->m_message = $message;
    }


    protected function renderContent() : void
    {
?>
<?= new ViewPageHeaderPartial($this->m_title, ""); ?>
<div class="alert alert-danger">
    <p><?= htmlspecialchars($this->m_message); ?></p>
</div>
<p><a href="/">Go to the dashboard</a></p>
<?php
    }
}
