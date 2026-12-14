<?php

/*
 * The administrators who can sign in, with forms to add one, delete one (other than yourself, and the last one), and
 * change your own password or email address. An administrator's email address is where their password reset links go
 * (see PasswordResetController).
 */

use Programster\AbstractView\AbstractView;
use Programster\PgsqlObjects\RecordCollection;

final class ViewAdminsPage extends AbstractView
{
    /** @var RecordCollection<AdminAccountRecord> */
    private readonly RecordCollection $m_admins;

    private readonly AdminAccountRecord $m_signedInAdmin;
    private readonly string $m_error;
    private readonly bool $m_canSendEmail;


    /**
     * @param RecordCollection<AdminAccountRecord> $admins - every administrator, by username.
     *
     * @param AdminAccountRecord $signedInAdmin - the administrator looking at the page.
     *
     * @param string $error - what was wrong with the last form, or "".
     *
     * @param bool $canSendEmail - whether the site can send email (see EmailSettings), without which email addresses
     * can be given, but no reset links are sent to them.
     */
    public function __construct(
        RecordCollection $admins,
        AdminAccountRecord $signedInAdmin,
        string $error,
        bool $canSendEmail
    )
    {
        $this->m_admins = $admins;
        $this->m_signedInAdmin = $signedInAdmin;
        $this->m_error = $error;
        $this->m_canSendEmail = $canSendEmail;
    }


    protected function renderContent() : void
    {
        $section = SiteSection::ADMINS;
        $minLength = NewAdminPassword::MIN_LENGTH;
        $maxEmailLength = EmailAddress::MAX_LENGTH;

        $ownEmail = $this->m_signedInAdmin->hasEmailAddress()
            ? $this->m_signedInAdmin->getEmailAddress()->toString()
            : "";

        $emailHint = $this->m_canSendEmail
            ? "Where their password reset links are sent, if they forget it."
            : "Where their password reset links would be sent, once the site's email settings are set up.";
?>
<div class="narrow-page">
    <?= new ViewPageHeaderPartial($section->getLabel(), $section->getDescription()); ?>
    <?php if ($this->m_error !== "") { ?>
        <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
    <?php } ?>
    <section class="panel">
        <div class="panel-body">
            <div class="table-wrap">
                <table class="table" data-sortable>
                    <thead>
                        <tr>
                            <th data-sort="text">Username</th>
                            <th data-sort="text">Email address</th>
                            <th data-sort="number">Added</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this->m_admins as $admin) { ?>
                            <?php
                            $isSelf = ($admin->getId() === $this->m_signedInAdmin->getId());
                            $adminPath = htmlspecialchars("/admins/" . (string) $admin->getId());
                            $confirm = "Delete the administrator {$admin->getUsername()}?";
                            ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($admin->getUsername()); ?>
                                    <?= $isSelf ? '<span class="badge tone-neutral">You</span>' : ""; ?>
                                </td>
                                <?php if ($admin->hasEmailAddress()) { ?>
                                    <td class="break-words">
                                        <?= htmlspecialchars($admin->getEmailAddress()->toString()); ?>
                                    </td>
                                <?php } else { ?>
                                    <td class="muted" data-sort-value="">None</td>
                                <?php } ?>
                                <td data-sort-value="<?= $admin->getCreatedAt(); ?>">
                                    <?= htmlspecialchars(TimeDisplay::format($admin->getCreatedAt())); ?>
                                </td>
                                <td>
                                    <?php if (!$isSelf && count($this->m_admins) > 1) { ?>
                                        <form
                                            method="post"
                                            action="<?= $adminPath; ?>/delete"
                                            data-confirm="<?= htmlspecialchars($confirm); ?>"
                                        >
                                            <button type="submit" class="btn btn-sm btn-danger-outline">Delete</button>
                                        </form>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    <form class="panel" method="post" action="/admins">
        <div class="panel-body stack">
            <h2 class="panel-title">Add an administrator</h2>
            <div class="field">
                <label class="label" for="username">Username</label>
                <p class="hint">Lowercase letters, digits, dots, underscores and hyphens.</p>
                <input
                    class="input"
                    type="text"
                    id="username"
                    name="username"
                    autocomplete="off"
                    autocapitalize="none"
                    pattern="[a-z0-9][a-z0-9._\-]{0,63}"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="new_admin_password">Password</label>
                <p class="hint">At least <?= $minLength; ?> characters. Give it to them somewhere safe.</p>
                <input
                    class="input"
                    type="password"
                    id="new_admin_password"
                    name="password"
                    autocomplete="new-password"
                    minlength="<?= $minLength; ?>"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="new_admin_email">Email address (optional)</label>
                <p class="hint"><?= htmlspecialchars($emailHint); ?></p>
                <input
                    class="input"
                    type="email"
                    id="new_admin_email"
                    name="email"
                    autocomplete="off"
                    maxlength="<?= $maxEmailLength; ?>"
                >
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Add the administrator</button>
            </div>
        </div>
    </form>
    <form class="panel" method="post" action="/admins/password">
        <div class="panel-body stack">
            <h2 class="panel-title">Change your password</h2>
            <input
                class="visually-hidden"
                type="text"
                name="username"
                autocomplete="username"
                value="<?= htmlspecialchars($this->m_signedInAdmin->getUsername()); ?>"
                tabindex="-1"
                aria-hidden="true"
                readonly
            >
            <div class="field">
                <label class="label" for="current_password">Current password</label>
                <input
                    class="input"
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >
            </div>
            <div class="field">
                <label class="label" for="new_password">New password</label>
                <p class="hint">At least <?= $minLength; ?> characters.</p>
                <input
                    class="input"
                    type="password"
                    id="new_password"
                    name="new_password"
                    autocomplete="new-password"
                    minlength="<?= $minLength; ?>"
                    required
                >
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Change your password</button>
            </div>
        </div>
    </form>
    <form class="panel" method="post" action="/admins/email">
        <div class="panel-body stack">
            <h2 class="panel-title">Change your email address</h2>
            <div class="field">
                <label class="label" for="email">Email address</label>
                <p class="hint">
                    Where your password reset links are sent, if you forget it. Leave it empty to remove it, so your
                    password can't be reset by email.
                </p>
                <input
                    class="input"
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="email"
                    maxlength="<?= $maxEmailLength; ?>"
                    value="<?= htmlspecialchars($ownEmail); ?>"
                >
            </div>
            <div class="field">
                <label class="label" for="email_current_password">Your password</label>
                <input
                    class="input"
                    type="password"
                    id="email_current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Change your email address</button>
            </div>
        </div>
    </form>
</div>
<script type="module" src="/js/AdminsPage.js"></script>
<?php
    }
}
