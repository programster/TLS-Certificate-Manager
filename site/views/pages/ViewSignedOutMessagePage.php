<?php

/*
 * A message for someone who isn't signed in, e.g. that a password reset link has been sent, with a link to go on to.
 */

use Programster\AbstractView\AbstractView;

final class ViewSignedOutMessagePage extends AbstractView
{
    private readonly string $m_heading;
    private readonly string $m_message;
    private readonly string $m_linkPath;
    private readonly string $m_linkText;


    /**
     * @param string $heading - what happened, e.g. "Check your email".
     * @param string $message - more about it, as plain text.
     * @param string $linkPath - the path of the page to go on to, e.g. "/sign-in".
     * @param string $linkText - what the link says.
     */
    public function __construct(string $heading, string $message, string $linkPath, string $linkText)
    {
        $this->m_heading = $heading;
        $this->m_message = $message;
        $this->m_linkPath = $linkPath;
        $this->m_linkText = $linkText;
    }


    protected function renderContent() : void
    {
?>
<div class="panel">
    <div class="panel-body">
        <div class="sign-in-brand">
            <img src="/favicon.svg" alt="">
            <h1><?= htmlspecialchars($this->m_heading); ?></h1>
        </div>
        <p><?= htmlspecialchars($this->m_message); ?></p>
        <p><a href="<?= htmlspecialchars($this->m_linkPath); ?>"><?= htmlspecialchars($this->m_linkText); ?></a></p>
    </div>
</div>
<?php
    }
}
