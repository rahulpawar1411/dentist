<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('settings');

$message = '';
$settings = getClinicSettings();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $settings = saveClinicSettings($_POST);
    $message = 'Settings saved successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_review_settings'])) {
    $settings = array_merge($settings, saveReviewSettings($_POST));
    $message = 'Google review settings saved successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_email_settings'])) {
    saveEmailSettings($_POST);
    $message = 'Email (SMTP) settings saved. Ab Billing se bill mail pe bhej sakte ho.';
}
$emailCfg = getEmailSettings();
$emailLogs = dbRows('SELECT * FROM email_logs ORDER BY created_at DESC LIMIT 10');

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Clinic settings</h2>
        <p class="text-muted mb-0">Configure your practice profile, automation rules, and default clinic preferences.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="post" action="settings.php">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3">Practice details</h5>
                    <div class="mb-3">
                        <label class="form-label">Clinic name</label>
                        <input type="text" name="clinic_name" class="form-control" value="<?= htmlspecialchars((string) ($settings['clinic_name'] ?? 'SmileCare Dental Clinic')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact phone</label>
                        <input type="text" name="contact_phone" class="form-control" value="<?= htmlspecialchars((string) ($settings['contact_phone'] ?? '+1 (800) 555-0142')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars((string) ($settings['email'] ?? 'hello@smilecareclinic.com')) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3">Account preferences</h5>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Reminder emails</span>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="reminder_emails" value="1" <?= !empty($settings['reminder_emails']) ? 'checked' : '' ?>>
                            </div>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Auto billing</span>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="auto_billing" value="1" <?= !empty($settings['auto_billing']) ? 'checked' : '' ?>>
                            </div>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Second reminder SMS</span>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="second_reminder_sms" value="1" <?= !empty($settings['second_reminder_sms']) ? 'checked' : '' ?>>
                            </div>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Multi-user access</span>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="multi_user_access" value="1" <?= !empty($settings['multi_user_access']) ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="text-muted small">All changes are saved in one action for a cleaner workflow.</div>
        <button type="submit" name="save_settings" value="1" class="btn btn-primary btn-lg px-4">Save all settings</button>
    </div>
</form>

<form method="post" action="settings.php" class="mt-4">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
            <h5 class="mb-3">Patient engagement & review settings</h5>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Google review URL</label>
                    <input type="url" name="google_review_url" class="form-control" value="<?= htmlspecialchars((string) ($settings['google_review_url'] ?? 'https://www.google.com/search?q=dental+clinic+review')) ?>" placeholder="https://maps.google.com/...">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="review_active" value="1" <?= !empty($settings['review_active']) ? 'checked' : '' ?>>
                        <label class="form-check-label">Active review link</label>
                    </div>
                </div>
            </div>
            <div class="mt-3 form-check form-switch">
                <input class="form-check-input" type="checkbox" name="invite_after_appointment" value="1" <?= !empty($settings['invite_after_appointment']) ? 'checked' : '' ?>>
                <label class="form-check-label">Invite patients to review after completed appointments</label>
            </div>
            <div class="mt-4 d-flex justify-content-end">
                <button type="submit" name="save_review_settings" value="1" class="btn btn-outline-primary">Save review settings</button>
            </div>
        </div>
    </div>
</form>

<form method="post" action="settings.php" class="mt-4">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
            <h5 class="mb-3">Email (SMTP) — Bill / Invoice mail pe bhejo</h5>
            <p class="text-muted small">Gmail: Host <code>smtp.gmail.com</code>, Port <code>587</code>, Encryption <code>tls</code>. Password = Gmail App Password.</p>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">SMTP Host</label><input name="smtp_host" class="form-control" value="<?= htmlspecialchars((string)($emailCfg['smtp_host']??'smtp.gmail.com')) ?>"></div>
                <div class="col-md-2"><label class="form-label">Port</label><input type="number" name="smtp_port" class="form-control" value="<?= (int)($emailCfg['smtp_port']??587) ?>"></div>
                <div class="col-md-3"><label class="form-label">Encryption</label><select name="encryption" class="form-select"><option value="tls" <?=($emailCfg['encryption']??'tls')==='tls'?'selected':''?>>tls (587)</option><option value="ssl" <?=($emailCfg['encryption']??'')==='ssl'?'selected':''?>>ssl (465)</option></select></div>
                <div class="col-md-3"><label class="form-label">From Name</label><input name="from_name" class="form-control" value="<?= htmlspecialchars((string)($emailCfg['from_name']??'Dental Clinic')) ?>"></div>
                <div class="col-md-6"><label class="form-label">SMTP User (Gmail)</label><input name="smtp_user" class="form-control" value="<?= htmlspecialchars((string)($emailCfg['smtp_user']??'')) ?>"></div>
                <div class="col-md-6"><label class="form-label">App Password</label><input type="password" name="smtp_pass" class="form-control" value="<?= htmlspecialchars((string)($emailCfg['smtp_pass']??'')) ?>"></div>
                <div class="col-md-12"><label class="form-label">From Email</label><input type="email" name="from_email" class="form-control" value="<?= htmlspecialchars((string)($emailCfg['from_email']??'')) ?>"></div>
            </div>
            <div class="mt-3 d-flex justify-content-end"><button name="save_email_settings" value="1" class="btn btn-primary">Save email settings</button></div>
            <?php if(!empty($emailLogs)): ?><h6 class="mt-4">Recent email logs</h6><?php foreach($emailLogs as $el): ?><div class="small border rounded p-2 mb-2"><?= htmlspecialchars($el['created_at']??'') ?> — <?= htmlspecialchars($el['to_email']??'') ?> — <?= htmlspecialchars($el['invoice_code']??'') ?> — <strong><?= htmlspecialchars($el['status']??'') ?></strong> — <?= htmlspecialchars($el['message']??'') ?></div><?php endforeach; ?><?php endif; ?>
        </div>
    </div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
