<?php

/*
 * The administrators who can sign in, with forms to add one, delete one (other than yourself, and the last one), and
 * change your own password.
 */

use Programster\AbstractView\AbstractView;
use Programster\PgsqlObjects\RecordCollection;

final class ViewAdminsPage extends AbstractView
{
    /** @var RecordCollection<AdminAccountRecord> */
    private readonly RecordCollection $m_admins;

    private readonly AdminAccountRecord $m_signedInAdmin;
    private readonly string $m_error;


    /**
     * @param RecordCollection<AdminAccountRecord> $admins - every administrator, by username.
     * @param AdminAccountRecord $signedInAdmin - the administrator looking at the page.
     * @param string $error - what was wrong with the last form, or "".
     */
    public function __construct(RecordCollection $admins, AdminAccountRecord $signedInAdmin, string $error)
    {
        $this->m_admins = $admins;
        $this->m_signedInAdmin = $signedInAdmin;
        $this->m_error = $error;
    }


    protected function renderContent() : void
    {
        $section = SiteSection::ADMINS;
        $minLength = NewAdminPassword::MIN_LENGTH;
?>
<div class="narrow-page">
    <?= new ViewPageHeaderPartial($section->getLabel(), $section->getDescription()); ?>
    <?php if ($this->m_error !== "") { ?>
        <div class="alert alert-danger" role="alert"><p><?= htmlspecialchars($this->m_error); ?></p></div>
    <?php } ?>
    <section class="panel">
        <div class="panel-body">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Username</th><th>Added</th><th></th></tr></thead>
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
                                <td><?= htmlspecialchars(TimeDisplay::format($admin->getCreatedAt())); ?></td>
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
</div>
<script type="module" src="/js/ConfirmPage.js"></script>
<?php
    }
}
