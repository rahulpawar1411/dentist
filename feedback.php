<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('feedback');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_feedback'])) {
    $message = createFeedback($_POST) ? 'Feedback submitted successfully.' : 'Could not save feedback.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_review_config'])) {
    $settings = saveReviewSettings($_POST);
    $message = 'Review settings updated successfully.';
}

$entries = getFeedbackEntries();
$reviewSettings = getReviewSettings();
$averageRating = count($entries) ? array_sum(array_map(static fn ($entry) => (float) ($entry['rating'] ?? 0), $entries)) / count($entries) : 0;
$patients = getPatients();
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Feedback & review management</h2>
        <p class="text-muted mb-0">Collect patient experience feedback and manage Google review redirection with clear clinic consent.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body">
                <h5 class="mb-3">Submit feedback</h5>
                <form method="post" action="feedback.php">
                    <div class="mb-3">
                        <label class="form-label">Patient</label>
                        <select name="patient_id" class="form-select" required>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= htmlspecialchars((string) ($patient['id'] ?? '')) ?>"><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rating</label>
                        <select name="rating" class="form-select">
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Average</option>
                            <option value="2">2 - Below expectation</option>
                            <option value="1">1 - Poor</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Comments</label>
                        <textarea name="comment" class="form-control" rows="4" placeholder="Tell us about the appointment experience"></textarea>
                    </div>
                    <button type="submit" name="save_feedback" value="1" class="btn btn-primary w-100">Save feedback</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Google review settings</h5>
                <form method="post" action="feedback.php">
                    <div class="mb-3">
                        <label class="form-label">Google review URL</label>
                        <input type="url" name="google_review_url" class="form-control" value="<?= htmlspecialchars((string) ($reviewSettings['google_review_url'] ?? 'https://www.google.com/search?q=dental+clinic+review')) ?>">
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="invite_after_appointment" value="1" <?= !empty($reviewSettings['invite_after_appointment']) ? 'checked' : '' ?>>
                        <label class="form-check-label">Invite after completed appointments</label>
                    </div>
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" name="review_active" value="1" <?= !empty($reviewSettings['review_active']) ? 'checked' : '' ?>>
                        <label class="form-check-label">Review link active</label>
                    </div>
                    <button type="submit" name="save_review_config" value="1" class="btn btn-outline-primary w-100">Save review config</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h5 class="mb-0">Feedback dashboard</h5>
                    <span class="badge bg-primary-subtle text-primary">Average rating: <?= number_format((float) $averageRating, 1) ?>/5</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($entries as $entry): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($entry['patient_name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($entry['rating'] ?? '0')) ?> / 5</td>
                                    <td><?= htmlspecialchars((string) ($entry['comment'] ?? '')) ?></td>
                                    <td><span class="badge bg-light text-dark"><?= htmlspecialchars((string) ($entry['status'] ?? 'New')) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
