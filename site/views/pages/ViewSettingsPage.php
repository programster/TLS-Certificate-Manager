<?php

/*
 * The site's settings: how it sends email, for password reset links. The settings saved here override any in the
 * environment (see SiteEmail), which are used when none are saved, and are shown in the form to start from. There's a
 * form to send a test email with the settings in use, and a button to remove the saved ones. The SMTP password is
 * never shown.
 */

use Programster\AbstractView\AbstractView;
use Programster\Phpmailer\SecurityProtocol;

final class ViewSettingsPage extends AbstractView
{
    private readonly EmailSettingsSourceEnum $m_source;
    private readonly EmailSettingsFormValues $m_values;
    private readonly string $m_testAddress;
    private readonly string $m_error;


    /**
     * @param EmailSettingsSourceEnum $source - where the email settings in use come from.
     *
     * @param EmailSettingsFormValues $values - what the form shows: the settings in use, the defaults, or what was
     * just sent, if it was wrong.
     *
     * @param string $testAddress - the address to offer to send a test email to, e.g. the administrator's own, or "".
     *
     * @param string $error - what was wrong with the last form, or "".
     */
    public function __construct(
        EmailSettingsSourceEnum $source,
        EmailSettingsFormValues $values,
        string $testAddress,
        string $error
    )
    {
        $this->m_source = $source;
        $this->m_values = $values;
        $this->m_testAddress = $testAddress;
        $this->m_error = $error;
    }


    protected function renderContent() : void
    {
        $section = SiteSection::SETTINGS;
        $values = $this->m_values;

        $passwordHint = $values->hasPassword()
            ? "Leave it empty to keep the one in use."
            : "The password for that username.";

        $securityLabels = [
            SecurityProtocol::TLS->value => "STARTTLS, usually on port 587",
            SecurityProtocol::SSL->value => "SSL/TLS, usually on port 465",
            SecurityProtocol::NONE->value => "None, only for a local testing tool",
        ];

        $removeConfirm = "Remove the email settings saved here? The environment's will be used instead, if it has any.";
?>
<div class="narrow-page">
    <?= new ViewPageHeaderPartial($section->getLabel(), $section->getDescription()); ?>
    <?php if ($this->m_error !== "") { ?>
        <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
    <?php } ?>
    <form class="panel" method="post" action="/settings/email">
        <div class="panel-body stack">
            <h2 class="panel-title">Email</h2>
            <p class="muted">
                The site only sends email for password reset links, to administrators who have given an email address.
                In use: <?= htmlspecialchars($this->m_source->getDescription()); ?>
            </p>
            <div class="field">
                <label class="label" for="smtp_host">SMTP server</label>
                <input
                    class="input"
                    type="text"
                    id="smtp_host"
                    name="smtp_host"
                    value="<?= htmlspecialchars($values->getSmtpHost()); ?>"
                    placeholder="smtp.example.com"
                    autocomplete="off"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="smtp_port">Port</label>
                <input
                    class="input"
                    type="number"
                    id="smtp_port"
                    name="smtp_port"
                    min="1"
                    max="65535"
                    value="<?= htmlspecialchars($values->getSmtpPort()); ?>"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="smtp_security">Security</label>
                <select class="input" id="smtp_security" name="smtp_security" required>
                    <?php foreach (SecurityProtocol::cases() as $protocol) { ?>
                        <?php $isSelected = ($protocol === $values->getSecurityProtocol()); ?>
                        <option value="<?= $protocol->value; ?>" <?= $isSelected ? "selected" : ""; ?>>
                            <?= htmlspecialchars($securityLabels[$protocol->value]); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="field">
                <label class="label" for="smtp_user">Username</label>
                <input
                    class="input"
                    type="text"
                    id="smtp_user"
                    name="smtp_user"
                    value="<?= htmlspecialchars($values->getSmtpUser()); ?>"
                    autocomplete="off"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="smtp_password">Password</label>
                <p class="hint"><?= htmlspecialchars($passwordHint); ?></p>
                <input
                    class="input"
                    type="password"
                    id="smtp_password"
                    name="smtp_password"
                    autocomplete="new-password"
                    <?= $values->hasPassword() ? "" : "required"; ?>
                >
            </div>
            <div class="field">
                <label class="label" for="from_address">From address</label>
                <input
                    class="input"
                    type="email"
                    id="from_address"
                    name="from_address"
                    maxlength="<?= EmailAddress::MAX_LENGTH; ?>"
                    value="<?= htmlspecialchars($values->getFromAddress()); ?>"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="from_name">From name</label>
                <input
                    class="input"
                    type="text"
                    id="from_name"
                    name="from_name"
                    value="<?= htmlspecialchars($values->getFromName()); ?>"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="site_url">Site address</label>
                <p class="hint">
                    The address administrators reach this site at, with no path, which the emailed links point to.
                </p>
                <input
                    class="input"
                    type="url"
                    id="site_url"
                    name="site_url"
                    value="<?= htmlspecialchars($values->getSiteUrl()); ?>"
                    placeholder="https://certs.example.com"
                    required
                >
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Save the email settings</button>
            </div>
        </div>
    </form>
    <?php if ($this->m_source !== EmailSettingsSourceEnum::NONE) { ?>
        <form class="panel" method="post" action="/settings/email/test">
            <div class="panel-body stack">
                <h2 class="panel-title">Send a test email</h2>
                <p class="muted">With the settings in use, to check they work.</p>
                <div class="field">
                    <label class="label" for="test_address">Send it to</label>
                    <input
                        class="input"
                        type="email"
                        id="test_address"
                        name="test_address"
                        maxlength="<?= EmailAddress::MAX_LENGTH; ?>"
                        value="<?= htmlspecialchars($this->m_testAddress); ?>"
                        required
                    >
                </div>
                <div>
                    <button type="submit" class="btn">Send a test email</button>
                </div>
            </div>
        </form>
    <?php } ?>
    <?php if ($this->m_source === EmailSettingsSourceEnum::WEB_INTERFACE) { ?>
        <form
            class="panel"
            method="post"
            action="/settings/email/remove"
            data-confirm="<?= htmlspecialchars($removeConfirm); ?>"
        >
            <div class="panel-body stack">
                <h2 class="panel-title">Remove the saved email settings</h2>
                <p class="muted">
                    The environment's settings are then used, if it has any. Otherwise, the site stops sending email.
                </p>
                <div>
                    <button type="submit" class="btn btn-danger-outline">Remove the email settings</button>
                </div>
            </div>
        </form>
    <?php } ?>
</div>
<script type="module" src="/js/SettingsPage.js"></script>
<?php
    }
}
