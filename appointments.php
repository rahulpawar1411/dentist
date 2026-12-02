<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('appointments');

$message = '';
$editAppointment = null;
$view = $_GET['view'] ?? 'list';
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$calendarMonth = $_GET['month'] ?? date('Y-m');

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    deleteAppointment((string) $_GET['id']);
    header('Location: appointments.php?view=' . urlencode($view));
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editAppointment = findItemById(getAppointments(), (string) $_GET['id']);
    if ($editAppointment) {
        $selectedDate = (string) ($editAppointment['date'] ?? $selectedDate);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_appointment'])) {
    $payload = [
        'patient_id' => $_POST['patient_id'] ?? '',
        'patient_name' => $_POST['patient_name'] ?? '',
        'doctor' => $_POST['doctor'] ?? '',
        'date' => $_POST['date'] ?? date('Y-m-d'),
        'time' => $_POST['time'] ?? '09:00',
        'type' => $_POST['type'] ?? 'Consultation',
        'status' => $_POST['status'] ?? 'Pending',
        'treatment_name' => $_POST['treatment_name'] ?? '',
        'medications' => $_POST['medications'] ?? '',
        'notes' => $_POST['notes'] ?? '',
    ];

    $selectedDoctor = trim((string) ($payload['doctor'] ?? ''));
    $selectedDate = trim((string) ($payload['date'] ?? date('Y-m-d')));
    $availableDoctors = getAvailableDoctorsForRequest($selectedDate, (string) ($payload['treatment_name'] ?? ''), $selectedDoctor);

    if ($selectedDoctor !== '' && empty($availableDoctors)) {
        $message = 'Selected doctor is not available for that date or treatment. Please choose another clinician or date.';
    } else {
        if (!empty($_POST['id'])) {
            updateAppointment((string) $_POST['id'], $payload);
            $message = 'Appointment updated successfully.';
        } else {
            createAppointment($payload);
            $message = 'Appointment scheduled successfully.';
        }

        $editAppointment = null;
        $selectedDate = $payload['date'];
        $calendarMonth = substr($payload['date'], 0, 7);
    }
}

$allAppointments = getAppointments();
$appointments = $allAppointments;
$doctors = getDoctors();
$patients = getPatients();
$requestedDate = trim((string) ($_GET['date'] ?? $selectedDate ?? date('Y-m-d')));
$requestedTreatment = trim((string) ($_GET['treatment_name'] ?? ''));
$availableDoctors = getAvailableDoctorsForRequest($requestedDate, $requestedTreatment);
$listPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$listPagination = paginateItems($allAppointments, $listPage, 6);
$appointmentsForList = $listPagination['items'];

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Appointment scheduling</h2>
        <p class="text-muted mb-0">Manage patient bookings, visit types, and consultation plans.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="btn-group mb-4" role="group">
    <a href="appointments.php?view=list" class="btn btn-<?= $view === 'list' ? 'primary' : 'outline-primary' ?>">List view</a>
    <a href="appointments.php?view=calendar" class="btn btn-<?= $view === 'calendar' ? 'primary' : 'outline-primary' ?>">Calendar view</a>
</div>

<?php if ($view === 'calendar'): ?>
    <?php
        $monthDate = new DateTimeImmutable($calendarMonth . '-01');
        $monthName = $monthDate->format('F Y');
        $daysInMonth = (int) $monthDate->format('t');
        $startDay = (int) $monthDate->format('N');
        $prevMonth = $monthDate->modify('-1 month')->format('Y-m');
        $nextMonth = $monthDate->modify('+2 month')->format('Y-m');
        $calendarCells = [];
        for ($i = 1; $i < $startDay; $i++) {
            $calendarCells[] = '';
        }
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $calendarCells[] = $day;
        }
        while (count($calendarCells) % 7 !== 0) {
            $calendarCells[] = '';
        }
    ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><?= htmlspecialchars($monthName) ?></h5>
                        <div class="btn-group btn-group-sm">
                            <a href="appointments.php?view=calendar&month=<?= urlencode($prevMonth) ?>&date=<?= urlencode($monthDate->modify('-1 month')->format('Y-m') . '-01') ?>" class="btn btn-outline-secondary">Prev</a>
                            <a href="appointments.php?view=calendar&month=<?= urlencode($nextMonth) ?>&date=<?= urlencode($monthDate->modify('+1 month')->format('Y-m') . '-01') ?>" class="btn btn-outline-secondary">Next</a>
                        </div>
                    </div>
                    <div class="calendar-grid">
                        <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayLabel): ?>
                            <div class="calendar-head"><?= $dayLabel ?></div>
                        <?php endforeach; ?>
                        <?php foreach ($calendarCells as $cell): ?>
                            <?php
                                $cellDate = null;
                                if ($cell !== '') {
                                    $cellDate = $monthDate->format('Y-m') . '-' . str_pad((string) $cell, 2, '0', STR_PAD_LEFT);
                                }
                            ?>
                            <div class="calendar-cell <?= $cellDate === $selectedDate ? 'selected' : '' ?>">
                                <?php if ($cell !== ''): ?>
                                    <div class="day-number"><?= $cell ?></div>
                                    <?php
                                        $cellAppointments = array_values(array_filter($appointments, function ($appointment) use ($cellDate) {
                                            return ($appointment['date'] ?? '') === $cellDate;
                                        }));
                                    ?>
                                    <?php foreach (array_slice($cellAppointments, 0, 2) as $appointment): ?>
                                        <div class="appointment-dot"><?= htmlspecialchars((string) ($appointment['patient_name'] ?? '')) ?></div>
                                    <?php endforeach; ?>
                                    <?php if (count($cellAppointments) > 2): ?>
                                        <div class="more-count">+<?= count($cellAppointments) - 2 ?> more</div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3">Quick add for <?= htmlspecialchars($selectedDate) ?></h5>
                    <form method="post" action="appointments.php?view=calendar&date=<?= urlencode($selectedDate) ?>&month=<?= urlencode($calendarMonth) ?>">
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <select name="patient_name" class="form-select" required>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?= htmlspecialchars((string) ($patient['name'] ?? '')) ?>"><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Availability check</label>
                            <?php if (empty($availableDoctors)): ?>
                                <div class="alert alert-light border mb-0 small">No doctors are available for the selected treatment and date.</div>
                            <?php else: ?>
                                <div class="small text-muted">Available doctors: <?= implode(', ', array_map(static fn ($doctor) => (string) ($doctor['name'] ?? ''), $availableDoctors)) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Doctor</label>
                            <select name="doctor" class="form-select" required>
                                <?php foreach ($doctors as $doctor): ?>
                                    <option value="<?= htmlspecialchars((string) ($doctor['name'] ?? '')) ?>"><?= htmlspecialchars((string) ($doctor['name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Time</label>
                                <input type="time" name="time" class="form-control" value="09:00" required>
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select">
                                <option value="Consultation">Consultation</option>
                                <option value="Cleaning">Cleaning</option>
                                <option value="Follow-up">Follow-up</option>
                                <option value="Emergency">Emergency</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="Pending">Pending</option>
                                <option value="Confirmed">Confirmed</option>
                                <option value="Checked-in">Checked-in</option>
                                <option value="In-Progress">In-Progress</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                                <option value="No-Show">No-Show</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Treatment</label>
                            <input type="text" name="treatment_name" class="form-control" placeholder="e.g. Teeth Whitening">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Medicines prescribed</label>
                            <textarea name="medications" class="form-control" rows="2" placeholder="e.g. Amoxicillin, pain relief tablets"></textarea>
                        </div>
                        <button type="submit" name="save_appointment" class="btn btn-primary w-100">Add appointment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3"><?= $editAppointment ? 'Update appointment' : 'Book appointment' ?></h5>
                    <form method="post" action="appointments.php?view=list">
                        <?php if ($editAppointment): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($editAppointment['id'] ?? '')) ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <select name="patient_name" class="form-select" required>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?= htmlspecialchars((string) ($patient['name'] ?? '')) ?>" <?= (($editAppointment['patient_name'] ?? '') === ($patient['name'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Doctor</label>
                            <select name="doctor" class="form-select" required>
                                <?php foreach ($doctors as $doctor): ?>
                                    <option value="<?= htmlspecialchars((string) ($doctor['name'] ?? '')) ?>" <?= (($editAppointment['doctor'] ?? '') === ($doctor['name'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars((string) ($doctor['name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Availability rule</label>
                            <div class="small text-muted">Only active dentists not on leave and with no conflicting appointment for the selected date are shown as available.</div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars((string) ($editAppointment['date'] ?? date('Y-m-d'))) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Time</label>
                                <input type="time" name="time" class="form-control" value="<?= htmlspecialchars((string) ($editAppointment['time'] ?? '09:00')) ?>" required>
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">Visit type</label>
                            <select name="type" class="form-select">
                                <?php foreach (['Consultation', 'Cleaning', 'Follow-up', 'Emergency'] as $type): ?>
                                    <option value="<?= $type ?>" <?= (($editAppointment['type'] ?? 'Consultation') === $type) ? 'selected' : '' ?>><?= $type ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['Pending', 'Confirmed', 'Checked-in', 'In-Progress', 'Completed', 'Cancelled', 'No-Show'] as $status): ?>
                                    <option value="<?= $status ?>" <?= (($editAppointment['status'] ?? 'Pending') === $status) ? 'selected' : '' ?>><?= $status ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Treatment</label>
                            <input type="text" name="treatment_name" class="form-control" value="<?= htmlspecialchars((string) ($editAppointment['treatment_name'] ?? '')) ?>" placeholder="e.g. Teeth Whitening">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Medicines prescribed</label>
                            <textarea name="medications" class="form-control" rows="2" placeholder="e.g. Antibiotic course, pain relief tablets"><?= htmlspecialchars((string) ($editAppointment['medications'] ?? '')) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars((string) ($editAppointment['notes'] ?? '')) ?></textarea>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="save_appointment" class="btn btn-primary w-100"><?= $editAppointment ? 'Update appointment' : 'Schedule appointment' ?></button>
                            <?php if ($editAppointment): ?>
                                <a class="btn btn-outline-secondary w-100" href="appointments.php?view=list">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="mb-0">Upcoming schedule</h5>
                        <span class="text-muted small">Showing <?= $listPagination['from'] ?>-<?= $listPagination['to'] ?> of <?= $listPagination['total'] ?> appointments</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointmentsForList as $appointment): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) ($appointment['id'] ?? '')) ?></td>
                                        <td><?= htmlspecialchars((string) ($appointment['patient_name'] ?? '')) ?></td>
                                        <td><?= htmlspecialchars((string) ($appointment['doctor'] ?? '')) ?></td>
                                        <td><?= htmlspecialchars((string) ($appointment['date'] ?? '')) ?> <?= htmlspecialchars((string) ($appointment['time'] ?? '')) ?></td>
                                        <td><span class="badge bg-success-subtle text-success"><?= htmlspecialchars((string) ($appointment['status'] ?? 'Pending')) ?></span></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="appointments.php?view=list&action=edit&id=<?= urlencode((string) ($appointment['id'] ?? '')) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="appointments.php?view=list&action=delete&id=<?= urlencode((string) ($appointment['id'] ?? '')) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this appointment?');">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($listPagination['total_pages'] > 1): ?>
                        <nav aria-label="Appointment pagination" class="mt-3">
                            <ul class="pagination pagination-sm justify-content-center mb-0">
                                <li class="page-item <?= $listPagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="appointments.php?view=list&page=<?= max(1, $listPagination['current_page'] - 1) ?>">Previous</a>
                                </li>
                                <?php for ($i = 1; $i <= $listPagination['total_pages']; $i++): ?>
                                    <li class="page-item <?= $i === $listPagination['current_page'] ? 'active' : '' ?>">
                                        <a class="page-link" href="appointments.php?view=list&page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $listPagination['current_page'] >= $listPagination['total_pages'] ? 'disabled' : '' ?>">
                                    <a class="page-link" href="appointments.php?view=list&page=<?= min($listPagination['total_pages'], $listPagination['current_page'] + 1) ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
