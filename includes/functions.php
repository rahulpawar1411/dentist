<?php

declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/data.php';

function getConnection(): ?PDO
{
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;

    } catch (PDOException $exception) {
        return null;
    }
}

function databaseIsAvailable(): bool
{
    $connection = getConnection();

    if ($connection === null) {
        return false;
    }

    try {
        $connection->query('SELECT 1');
        return true;
    } catch (Throwable $exception) {
        return false;
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function verifyCsrf(): bool
{
    return isset($_POST['csrf_token']) && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) $_POST['csrf_token']);
}

function checkSessionTimeout(): void
{
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity'] > 1800)) {
        logoutUser();
    }
    $_SESSION['last_activity'] = time();
}

function searchPatients(string $query): array
{
    $query = trim($query);
    $all = getPatients();
    if ($query === '') {
        return $all;
    }
    $q = strtolower($query);
    return array_values(array_filter($all, static fn($p) => str_contains(strtolower((string) ($p['name'] ?? '')), $q) || str_contains(strtolower((string) ($p['phone'] ?? '')), $q) || str_contains(strtolower((string) ($p['id'] ?? '')), $q) || str_contains(strtolower((string) ($p['email'] ?? '')), $q)));
}

function findDuplicatePatient(string $phone, string $email = '', ?string $excludeId = null): ?array
{
    foreach (getPatients() as $p) {
        if ($excludeId !== null && (string) ($p['id'] ?? '') === $excludeId) {
            continue;
        }
        if ($phone !== '' && trim((string) ($p['phone'] ?? '')) === trim($phone)) {
            return $p;
        }
        if ($email !== '' && strtolower(trim((string) ($p['email'] ?? ''))) === strtolower(trim($email))) {
            return $p;
        }
    }
    return null;
}

function isDoctorOnLeaveOrHoliday(string $doctorName, string $date): bool
{
    $leave = dbRows('SELECT id FROM doctor_leaves WHERE leave_date=? AND doctor_id IN (SELECT id FROM doctors WHERE name=?)', [$date, $doctorName]);
    if (!empty($leave)) {
        return true;
    }
    $hol = dbRows('SELECT id FROM clinic_holidays WHERE holiday_date=?', [$date]);
    return !empty($hol);
}

function formatINR(float $amount): string
{
    $isNegative = $amount < 0;
    $amount = abs($amount);
    $integerPart = (int) floor($amount);
    $fractionPart = (int) round(($amount - $integerPart) * 100);
    $integerText = (string) $integerPart;

    if (strlen($integerText) > 3) {
        $lastThree = substr($integerText, -3);
        $remaining = substr($integerText, 0, -3);

        if ($remaining !== '') {
            $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
            $integerText = $remaining . ',' . $lastThree;
        }
    }

    $formatted = $integerText . '.' . str_pad((string) $fractionPart, 2, '0', STR_PAD_LEFT);

    return '₹' . ($isNegative ? '-' : '') . $formatted;
}

function findItemById(array $items, string $id): ?array
{
    foreach ($items as $item) {
        if ((string) ($item['id'] ?? '') === $id) {
            return $item;
        }
    }

    return null;
}

function updateItemById(array &$items, string $id, array $updatedItem): bool
{
    foreach ($items as $index => $item) {
        if ((string) ($item['id'] ?? '') === $id) {
            $items[$index] = array_merge($item, $updatedItem);
            return true;
        }
    }

    return false;
}

function deleteItemById(array &$items, string $id): bool
{
    foreach ($items as $index => $item) {
        if ((string) ($item['id'] ?? '') === $id) {
            unset($items[$index]);
            $items = array_values($items);
            return true;
        }
    }

    return false;
}

function generateId(array $items, string $prefix): string
{
    $highest = 0;

    foreach ($items as $item) {
        if (!isset($item['id'])) {
            continue;
        }

        if (!is_string($item['id']) && !is_numeric($item['id'])) {
            continue;
        }

        $value = is_numeric($item['id']) ? (int) $item['id'] : preg_replace('/\D+/', '', (string) $item['id']);
        $number = (int) ($value ?: 0);

        if ($number > $highest) {
            $highest = $number;
        }
    }

    return $prefix . '-' . ($highest + 1);
}

/**
 * Master menu tree = single source for sidebar AND role access checkboxes.
 * 'primary' items own the permission checkbox; other items just reuse that permission.
 */
function getMenuTree(): array
{
    return [
        ['key' => 'main', 'title' => '', 'icon' => 'bi-house', 'items' => [
            ['label' => 'Dashboard', 'url' => 'dashboard.php', 'permission' => 'dashboard', 'icon' => 'bi-speedometer2', 'primary' => true],
            ['label' => 'New Appointment', 'url' => 'appointments.php', 'permission' => 'appointments', 'icon' => 'bi-plus-circle'],
            ['label' => 'Tutorial', 'url' => 'tutorial.php', 'permission' => 'dashboard', 'icon' => 'bi-journal-text'],
        ]],
        ['key' => 'master', 'title' => 'Master', 'icon' => 'bi-sliders', 'items' => [
            ['label' => 'Roles & Menu Access', 'url' => 'roles.php', 'permission' => 'users', 'icon' => 'bi-shield-check', 'primary' => true, 'perm_label' => 'Roles & Users (master)'],
            ['label' => 'Users', 'url' => 'users.php', 'permission' => 'users', 'icon' => 'bi-person-gear'],
            ['label' => 'Doctors', 'url' => 'doctors.php', 'permission' => 'doctors', 'icon' => 'bi-person-video3', 'primary' => true],
            ['label' => 'Treatments', 'url' => 'treatments.php', 'permission' => 'treatments', 'icon' => 'bi-heart-pulse', 'primary' => true],
            ['label' => 'Settings', 'url' => 'settings.php', 'permission' => 'settings', 'icon' => 'bi-gear', 'primary' => true],
        ]],
        ['key' => 'patients', 'title' => 'Patients', 'icon' => 'bi-people', 'items' => [
            ['label' => 'Patients', 'url' => 'patients.php', 'permission' => 'patients', 'icon' => 'bi-people', 'primary' => true],
            ['label' => 'Patient Statement', 'url' => 'patient_statement.php', 'permission' => 'patients', 'icon' => 'bi-file-earmark-text'],
            ['label' => 'Portal', 'url' => 'portal.php', 'permission' => 'portal', 'icon' => 'bi-person-badge', 'primary' => true],
            ['label' => 'Billing', 'url' => 'billing.php', 'permission' => 'billing', 'icon' => 'bi-receipt', 'primary' => true],
            ['label' => 'Family', 'url' => 'family_accounts.php', 'permission' => 'family', 'icon' => 'bi-people', 'primary' => true],
            ['label' => 'Feedback', 'url' => 'feedback.php', 'permission' => 'feedback', 'icon' => 'bi-chat-left-text', 'primary' => true],
        ]],
        ['key' => 'scheduling', 'title' => 'Scheduling & Clinical', 'icon' => 'bi-calendar3', 'items' => [
            ['label' => 'Appointments', 'url' => 'appointments.php?view=calendar', 'permission' => 'appointments', 'icon' => 'bi-calendar3', 'primary' => true],
            ['label' => 'Doctor Schedule', 'url' => 'schedule.php', 'permission' => 'schedule', 'icon' => 'bi-calendar-week', 'primary' => true],
            ['label' => 'Dental Chart', 'url' => 'dental_chart.php', 'permission' => 'chart', 'icon' => 'bi-grid', 'primary' => true],
            ['label' => 'Prescription', 'url' => 'prescription.php', 'permission' => 'prescription', 'icon' => 'bi-file-earmark-medical', 'primary' => true],
            ['label' => 'Documents', 'url' => 'documents.php', 'permission' => 'documents', 'icon' => 'bi-folder2-open', 'primary' => true],
        ]],
        ['key' => 'analytic', 'title' => 'Analytic & Stock', 'icon' => 'bi-bar-chart', 'items' => [
            ['label' => 'Reports', 'url' => 'reports.php', 'permission' => 'reports', 'icon' => 'bi-bar-chart', 'primary' => true],
            ['label' => 'Payroll', 'url' => 'payroll.php', 'permission' => 'payroll', 'icon' => 'bi-cash-coin', 'primary' => true],
            ['label' => 'Loyalty', 'url' => 'loyalty.php', 'permission' => 'loyalty', 'icon' => 'bi-gift', 'primary' => true],
            ['label' => 'Inventory', 'url' => 'inventory.php', 'permission' => 'inventory', 'icon' => 'bi-box-seam', 'primary' => true],
        ]],
    ];
}

/** Every permission key that exists in the menu tree. */
function allPermissionKeys(): array
{
    $keys = [];
    foreach (getMenuTree() as $group) {
        foreach ($group['items'] as $item) {
            $keys[$item['permission']] = true;
        }
    }
    return array_keys($keys);
}

function getDefaultRoles(): array
{
    return [
        'admin' => ['label' => 'Admin', 'permissions' => allPermissionKeys()],
        'reception' => ['label' => 'Reception', 'permissions' => ['dashboard','patients','appointments','billing','reports','portal','family','feedback','documents','loyalty','prescription']],
        'doctor' => ['label' => 'Doctor', 'permissions' => ['dashboard','appointments','patients','portal','reports','chart','prescription','documents','schedule']],
        'manager' => ['label' => 'Manager', 'permissions' => ['dashboard','patients','appointments','billing','reports','settings','feedback','loyalty','inventory','schedule']],
    ];
}

/** Roles live in the `roles` table (edit them on Roles & Menu Access). Admin always has every menu. */
function getRoles(bool $refresh = false): array
{
    static $cache = null;
    if ($refresh) {
        $cache = null;
    }
    if ($cache !== null) {
        return $cache;
    }
    $rows = dbRows('SELECT * FROM roles ORDER BY is_system DESC, label ASC');
    if (empty($rows)) {
        foreach (getDefaultRoles() as $key => $r) {
            dbExec('INSERT IGNORE INTO roles (role_key, label, permissions, is_system) VALUES (?,?,?,1)', [$key, $r['label'], json_encode($r['permissions'])]);
        }
        $rows = dbRows('SELECT * FROM roles ORDER BY is_system DESC, label ASC');
    }
    if (empty($rows)) {
        return $cache = getDefaultRoles();
    }
    $roles = [];
    foreach ($rows as $r) {
        $perms = json_decode((string) ($r['permissions'] ?? ''), true);
        $roles[(string) $r['role_key']] = [
            'label' => (string) $r['label'],
            'permissions' => is_array($perms) ? array_values($perms) : [],
            'system' => (bool) ($r['is_system'] ?? false),
        ];
    }
    if (isset($roles['admin'])) {
        $roles['admin']['permissions'] = allPermissionKeys();
    }
    return $cache = $roles;
}
function normalizePermissions($permissions): array
{
    if (!is_array($permissions)) {
        return [];
    }

    $result = [];
    foreach ($permissions as $permission) {
        $value = trim((string) $permission);
        if ($value !== '') {
            $result[] = $value;
        }
    }

    return array_values(array_unique($result));
}

function userHasPermission(string $permission): bool
{
    $current = currentUser();
    if (!$current) {
        return false;
    }

    $permissions = normalizePermissions($current['permissions'] ?? []);
    return in_array($permission, $permissions, true) || in_array('*', $permissions, true);
}

function requirePermission(string $permission): void
{
    if (!userHasPermission($permission)) {
        header('Location: dashboard.php');
        exit;
    }
}

function getAvailableDoctorsForRequest(string $date, string $treatmentName = '', string $preferredDoctorName = ''): array
{
    $date = trim($date);
    if ($date === '') {
        return [];
    }

    $doctors = getDoctors();
    $appointments = getAppointments();
    $treatmentNameNormalized = strtolower(trim($treatmentName));
    $available = [];

    foreach ($doctors as $doctor) {
        $doctorName = trim((string) ($doctor['name'] ?? ''));
        if ($doctorName === '') {
            continue;
        }

        if (strtolower((string) ($doctor['status'] ?? 'Available')) === 'on leave') {
            continue;
        }

        if (isDoctorOnLeaveOrHoliday($doctorName, $date)) {
            continue;
        }

        if ($preferredDoctorName !== '' && strtolower($doctorName) !== strtolower($preferredDoctorName)) {
            continue;
        }

        $matches = true;
        if ($treatmentNameNormalized !== '') {
            $specialty = strtolower((string) ($doctor['specialty'] ?? ''));
            $description = strtolower($doctorName . ' ' . $specialty . ' ' . $treatmentName);
            $matches = str_contains($description, $treatmentNameNormalized)
                || str_contains($specialty, $treatmentNameNormalized)
                || str_contains(strtolower($doctorName), $treatmentNameNormalized);
        }

        if (!$matches) {
            continue;
        }

        $blocked = false;
        foreach ($appointments as $appointment) {
            if ((string) ($appointment['doctor'] ?? '') !== $doctorName) {
                continue;
            }

            if ((string) ($appointment['date'] ?? '') !== $date) {
                continue;
            }

            if ((string) ($appointment['status'] ?? '') === 'Cancelled') {
                continue;
            }

            $blocked = true;
            break;
        }

        if (!$blocked) {
            $available[] = $doctor;
        }
    }

    return $available;
}

function getPatientPortalData(string $patientId): array
{
    $patient = findItemById(getPatients(), $patientId);
    if ($patient === null) {
        $patients = getPatients();
        $patient = $patients[0] ?? null;
    }

    $patientName = (string) ($patient['name'] ?? '');
    $appointments = array_values(array_filter(getAppointments(), static function ($appointment) use ($patientId, $patientName) {
        $matchId = (string) ($appointment['patient_id'] ?? '') === $patientId;
        $matchName = trim((string) ($appointment['patient_name'] ?? '')) === trim($patientName);
        return $matchId || $matchName;
    }));

    $history = getPatientHistory($patientId, $patientName);
    $invoices = array_values(array_filter(getInvoices(), static function ($invoice) use ($patientName) {
        return strtolower(trim((string) ($invoice['patient_name'] ?? ''))) === strtolower(trim($patientName));
    }));

    return [
        'patient' => $patient,
        'appointments' => $appointments,
        'history' => $history,
        'invoices' => $invoices,
        'family_accounts' => array_values(array_filter(getFamilyAccounts(), static function ($account) use ($patientId, $patientName) {
            return (string) ($account['patient_id'] ?? '') === $patientId || strtolower((string) ($account['patient_name'] ?? '')) === strtolower($patientName);
        })),
    ];
}

function dbRows(string $sql, array $params = []): array
{
    $pdo = getConnection();
    if ($pdo === null) {
        return [];
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function dbExec(string $sql, array $params = []): bool
{
    $pdo = getConnection();
    if ($pdo === null) {
        return false;
    }
    try {
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    } catch (Throwable) {
        return false;
    }
}

function auditLog(string $action, ?string $table, ?string $recordId, ?string $details = null): void
{
    $user = currentUser();
    dbExec('INSERT INTO audit_logs (user_name, action, table_name, record_id, details) VALUES (?,?,?,?,?)', [($user['name'] ?? 'system'), $action, $table, $recordId, $details]);
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void
{
    if (!currentUser()) {
        header('Location: index.php');
        exit;
    }
    // Refresh this user's effective menu access (role + his own custom access), so changes apply without re-login.
    $uid = (int) ($_SESSION['user']['id'] ?? 0);
    foreach (getUsers() as $dbUser) {
        if ((int) $dbUser['id'] === $uid) {
            $_SESSION['user']['permissions'] = $dbUser['permissions'];
            break;
        }
    }
    // CSRF protection for every state-changing POST
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !verifyCsrf()) {
        http_response_code(400);
        exit('Invalid or expired form token. Please go back, refresh the page and try again.');
    }
}

/** Output-buffer callback: adds the CSRF hidden field to every POST form. */
function injectCsrfField(string $html): string
{
    $field = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
    return preg_replace('/(<form\b[^>]*\bmethod\s*=\s*["\']?post["\']?[^>]*>)/i', '$1' . $field, $html) ?? $html;
}

function logoutUser(): void
{
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

function getTotalRevenue(): float
{
    $total = 0.0;

    foreach (getInvoices() as $invoice) {
        $total += (float) ($invoice['total'] ?? 0);
    }

    return round($total, 2);
}

function getPatientHistory(string $patientId, string $patientName = ''): array
{
    $history = [];
    $patientId = trim($patientId);
    $patientName = trim($patientName);

    foreach (getAppointments() as $appointment) {
        $appointmentPatientId = (string) ($appointment['patient_id'] ?? '');
        $appointmentPatientName = (string) ($appointment['patient_name'] ?? '');

        if (($patientId !== '' && $appointmentPatientId === $patientId)
            || ($patientName !== '' && $appointmentPatientName === $patientName)
            || ($patientId === '' && $patientName === '' && $appointmentPatientName !== '')) {
            $history[] = [
                'id' => $appointment['id'] ?? '',
                'date' => $appointment['date'] ?? '',
                'time' => $appointment['time'] ?? '',
                'doctor' => $appointment['doctor'] ?? '',
                'type' => $appointment['type'] ?? 'Consultation',
                'status' => $appointment['status'] ?? 'Pending',
                'treatment_name' => $appointment['treatment_name'] ?? '',
                'medications' => $appointment['medications'] ?? '',
                'notes' => $appointment['notes'] ?? '',
            ];
        }
    }

    usort($history, static function ($left, $right) {
        return strcmp((string) ($right['date'] ?? ''), (string) ($left['date'] ?? ''));
    });

    return $history;
}

function paginateItems(array $items, int $page = 1, int $perPage = 8): array
{
    $total = count($items);
    $totalPages = $total === 0 ? 1 : (int) ceil($total / max(1, $perPage));
    $page = max(1, min((int) $page, $totalPages));
    $offset = ($page - 1) * $perPage;

    return [
        'items' => array_slice($items, $offset, $perPage),
        'current_page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
        'from' => $total === 0 ? 0 : $offset + 1,
        'to' => min($offset + $perPage, $total),
    ];
}

function getFilteredInvoices(array $filters = []): array
{
    $invoices = getInvoices();
    $startDate = trim((string) ($filters['start_date'] ?? ''));
    $endDate = trim((string) ($filters['end_date'] ?? ''));
    $status = strtolower(trim((string) ($filters['status'] ?? '')));
    $paymentMethod = strtolower(trim((string) ($filters['payment_method'] ?? '')));
    $search = strtolower(trim((string) ($filters['search'] ?? '')));
    $doctor = trim((string) ($filters['doctor'] ?? ''));

    $doctorMap = [];
    if ($doctor !== '') {
        foreach (getAppointments() as $appointment) {
            $appointmentDoctor = trim((string) ($appointment['doctor'] ?? ''));
            $patientName = trim((string) ($appointment['patient_name'] ?? ''));
            if ($appointmentDoctor === $doctor) {
                $doctorMap[$patientName] = true;
            }
        }
    }

    $filtered = [];

    foreach ($invoices as $invoice) {
        $invoiceDate = (string) ($invoice['date'] ?? '');
        $invoiceStatus = strtolower(trim((string) ($invoice['status'] ?? '')));
        $invoicePaymentMethod = strtolower(trim((string) ($invoice['payment_method'] ?? '')));
        $patientName = strtolower(trim((string) ($invoice['patient_name'] ?? '')));

        if ($startDate !== '' && $invoiceDate < $startDate) {
            continue;
        }

        if ($endDate !== '' && $invoiceDate > $endDate) {
            continue;
        }

        if ($status !== '' && $invoiceStatus !== $status) {
            continue;
        }

        if ($paymentMethod !== '' && $invoicePaymentMethod !== $paymentMethod) {
            continue;
        }

        if ($search !== '' && strpos($patientName, $search) === false) {
            continue;
        }

        if ($doctor !== '') {
            $patient = trim((string) ($invoice['patient_name'] ?? ''));
            if (!isset($doctorMap[$patient])) {
                continue;
            }
        }

        $filtered[] = $invoice;
    }

    usort($filtered, static function ($left, $right) {
        return strcmp((string) ($right['date'] ?? ''), (string) ($left['date'] ?? ''));
    });

    return $filtered;
}

function getDoctorPayrollSummary(): array
{
    $doctors = getDoctors();
    $appointments = getAppointments();
    $summary = [];

    foreach ($doctors as $doctor) {
        $doctorName = trim((string) ($doctor['name'] ?? ''));
        $baseSalary = (float) ($doctor['base_salary'] ?? 0);
        $consultationFee = (float) ($doctor['consultation_fee'] ?? 0);
        $commissionPercent = (float) ($doctor['commission_percent'] ?? 0);
        $appointmentCount = 0;
        $consultationRevenue = 0.0;

        foreach ($appointments as $appointment) {
            if ((string) ($appointment['doctor'] ?? '') === $doctorName) {
                $appointmentCount++;
                $consultationRevenue += $consultationFee;
            }
        }

        $doctorShare = $consultationRevenue * ($commissionPercent / 100);
        $netPayable = $doctorShare + $consultationRevenue - $baseSalary;

        $summary[] = [
            'id' => $doctor['id'] ?? null,
            'name' => $doctorName,
            'specialty' => $doctor['specialty'] ?? '',
            'status' => $doctor['status'] ?? 'Available',
            'base_salary' => $baseSalary,
            'consultation_fee' => $consultationFee,
            'commission_percent' => $commissionPercent,
            'appointment_count' => $appointmentCount,
            'consultation_revenue' => $consultationRevenue,
            'doctor_share' => $doctorShare,
            'net_payable' => $netPayable,
        ];
    }

    usort($summary, static function ($left, $right) {
        return (float) ($right['net_payable'] ?? 0) <=> (float) ($left['net_payable'] ?? 0);
    });

    return $summary;
}

function getDashboardStats(): array
{
    $patients = getPatients();
    $appointments = getAppointments();
    $today = date('Y-m-d');
    $month = date('m');
    $year = date('Y');

    $appointmentsToday = 0;
    foreach ($appointments as $appointment) {
        if (($appointment['date'] ?? '') === $today) {
            $appointmentsToday++;
        }
    }

    $monthlyRevenue = 0.0;
    foreach (getInvoices() as $invoice) {
        $date = $invoice['date'] ?? '';
        if (strlen($date) >= 7 && substr($date, 5, 2) === $month && substr($date, 0, 4) === (string) $year) {
            $monthlyRevenue += (float) ($invoice['total'] ?? 0);
        }
    }

    $followUps = 0;
    foreach ($patients as $patient) {
        if (($patient['status'] ?? '') === 'Follow-up') {
            $followUps++;
        }
    }

    return [
        'patients' => count($patients),
        'appointments_today' => $appointmentsToday,
        'monthly_revenue' => round($monthlyRevenue, 2),
        'follow_ups' => $followUps,
    ];
}

function findDoctorById(string $id): ?array
{
    foreach (getDoctors() as $doctor) {
        if ((string) ($doctor['id'] ?? '') === $id) {
            return $doctor;
        }
    }

    return null;
}

function roleBadgeClass(string $role): string
{
    $map = [
        'admin' => 'bg-primary',
        'reception' => 'bg-info',
        'doctor' => 'bg-success',
        'manager' => 'bg-warning text-dark',
    ];

    return $map[$role] ?? 'bg-secondary';
}

// Email feature removed

function getEmailSettings(): array
{
    $rows = dbRows('SELECT * FROM email_settings WHERE id=1');
    if (!empty($rows)) { return $rows[0]; }
    return ['smtp_host'=>'smtp.gmail.com','smtp_port'=>587,'smtp_user'=>'','smtp_pass'=>'','from_email'=>'','from_name'=>'Dental Clinic','encryption'=>'tls'];
}
function saveEmailSettings(array $v): void
{
    dbExec('UPDATE email_settings SET smtp_host=?,smtp_port=?,smtp_user=?,smtp_pass=?,from_email=?,from_name=?,encryption=? WHERE id=1', [trim((string)($v['smtp_host']??'smtp.gmail.com')), (int)($v['smtp_port']??587), trim((string)($v['smtp_user']??'')), trim((string)($v['smtp_pass']??'')), trim((string)($v['from_email']??'')), trim((string)($v['from_name']??'Dental Clinic')), trim((string)($v['encryption']??'tls'))]);
    auditLog('update','email_settings','1','smtp settings');
}
function smtpSend(string $to, string $subject, string $htmlBody): array
{
    $cfg = getEmailSettings();
    $host = trim((string) ($cfg['smtp_host'] ?? ''));
    $user = trim((string) ($cfg['smtp_user'] ?? ''));
    $pass = trim((string) ($cfg['smtp_pass'] ?? ''));
    $from = trim((string) ($cfg['from_email'] ?? '')) ?: $user;
    $fromName = trim((string) ($cfg['from_name'] ?? 'Dental Clinic'));
    $port = (int) ($cfg['smtp_port'] ?? 587);
    $enc = trim((string) ($cfg['encryption'] ?? 'tls'));

    if ($host === '' || $user === '' || $pass === '' || $from === '') {
        return ['ok' => true, 'demo' => true, 'msg' => 'Demo mode: SMTP not configured, email not actually sent. Go to Settings > Email (SMTP) and add your Gmail App Password.'];
    }

    $fp = @stream_socket_client(($port === 465 ? 'ssl://' : '') . $host . ':' . $port, $errno, $errstr, 15);
    if (!$fp) {
        return ['ok' => false, 'msg' => 'SMTP connect failed: ' . $errstr];
    }
    stream_set_timeout($fp, 15);

    $read = static function () use ($fp): string {
        $r = '';
        while (($line = fgets($fp, 512)) !== false) {
            $r .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $r;
    };
    $cmd = static function (string $c, string $expect) use ($fp, $read): ?string {
        fwrite($fp, $c . "\r\n");
        $r = $read();
        return str_starts_with($r, $expect) ? null : trim($r);
    };
    $fail = static function (string $step, ?string $resp) use ($fp): array {
        @fwrite($fp, "QUIT\r\n");
        @fclose($fp);
        return ['ok' => false, 'msg' => 'SMTP error at ' . $step . ': ' . ($resp ?: 'no response')];
    };

    $greet = $read();
    if (!str_starts_with($greet, '220')) {
        return $fail('connect', $greet);
    }
    if (($e = $cmd('EHLO localhost', '250')) !== null) {
        return $fail('EHLO', $e);
    }
    if ($enc === 'tls' && $port !== 465) {
        if (($e = $cmd('STARTTLS', '220')) !== null) {
            return $fail('STARTTLS', $e);
        }
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            return $fail('TLS', 'TLS handshake failed');
        }
        if (($e = $cmd('EHLO localhost', '250')) !== null) {
            return $fail('EHLO', $e);
        }
    }
    if (($e = $cmd('AUTH LOGIN', '334')) !== null) {
        return $fail('AUTH', $e);
    }
    if (($e = $cmd(base64_encode($user), '334')) !== null) {
        return $fail('username', $e);
    }
    if (($e = $cmd(base64_encode($pass), '235')) !== null) {
        return $fail('login (check Gmail App Password)', $e);
    }
    if (($e = $cmd('MAIL FROM:<' . $from . '>', '250')) !== null) {
        return $fail('MAIL FROM', $e);
    }
    if (($e = $cmd('RCPT TO:<' . $to . '>', '250')) !== null) {
        return $fail('RCPT TO', $e);
    }
    if (($e = $cmd('DATA', '354')) !== null) {
        return $fail('DATA', $e);
    }

    $headers = 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . ">\r\n"
        . 'To: <' . $to . ">\r\n"
        . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
        . 'Date: ' . date('r') . "\r\n"
        . 'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $host . ">\r\n"
        . "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
    $body = chunk_split(base64_encode($htmlBody));
    fwrite($fp, $headers . $body . "\r\n.\r\n");
    $resp = $read();
    if (!str_starts_with($resp, '250')) {
        return $fail('send', $resp);
    }
    @fwrite($fp, "QUIT\r\n");
    @fclose($fp);

    return ['ok' => true, 'demo' => false, 'msg' => 'Email sent to ' . $to];
}

function getPatientEmailByName(string $name): string
{
    foreach (getPatients() as $p) {
        if (strcasecmp((string) $p['name'], $name) === 0 && filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            return (string) $p['email'];
        }
    }
    return '';
}

function sendInvoiceEmail(string $invoiceId, string $toEmail): array
{
    $invoice = findItemById(getInvoices(), $invoiceId);
    if (!$invoice) {
        return ['ok' => false, 'msg' => 'Invoice not found.'];
    }
    $settings = getClinicSettings();
    $clinic = htmlspecialchars((string) $settings['clinic_name']);
    $subject = 'Invoice ' . $invoiceId . ' from ' . $settings['clinic_name'] . ' - ' . formatINR((float) $invoice['total']);
    $gross = (float) $invoice['total'] + (float) $invoice['discount'];
    $row = static fn (string $k, string $v): string => '<tr><td style="padding:8px 12px;border:1px solid #e5e7eb;background:#f9fafb">' . $k . '</td><td style="padding:8px 12px;border:1px solid #e5e7eb;text-align:right">' . $v . '</td></tr>';
    $body = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#1f2937">'
        . '<h2 style="color:#0d6efd;margin-bottom:4px">' . $clinic . '</h2>'
        . '<p style="margin-top:0;color:#6b7280">' . htmlspecialchars((string) $settings['contact_phone']) . ' | ' . htmlspecialchars((string) $settings['email']) . '</p>'
        . '<p>Dear ' . htmlspecialchars((string) $invoice['patient_name']) . ',</p>'
        . '<p>Thank you for visiting us. Here is your invoice.</p>'
        . '<table style="border-collapse:collapse;width:100%">'
        . $row('Invoice no.', htmlspecialchars($invoiceId))
        . $row('Date', htmlspecialchars((string) $invoice['date']))
        . $row('Amount', formatINR($gross))
        . $row('Discount', formatINR((float) $invoice['discount']))
        . $row('<strong>Total payable</strong>', '<strong>' . formatINR((float) $invoice['total']) . '</strong>')
        . $row('Payment method', htmlspecialchars((string) $invoice['payment_method']))
        . $row('Status', htmlspecialchars((string) $invoice['status']))
        . '</table>'
        . ($invoice['notes'] !== '' ? '<p><em>' . htmlspecialchars((string) $invoice['notes']) . '</em></p>' : '')
        . '<p>We wish you a healthy smile!<br>' . $clinic . '</p></div>';

    $res = smtpSend($toEmail, $subject, $body);
    $status = !$res['ok'] ? 'Failed' : (!empty($res['demo']) ? 'Demo' : 'Sent');
    dbExec('INSERT INTO email_logs (invoice_code,to_email,subject,status,message) VALUES (?,?,?,?,?)', [$invoiceId, $toEmail, $subject, $status, $res['msg'] ?? '']);
    auditLog('email', 'invoices', $invoiceId, $toEmail . ' - ' . $status);
    return $res;
}

/** Called when billing is complete (invoice Paid): emails the invoice to the patient's email on file. */
function emailInvoiceToPatient(string $invoiceId): string
{
    $invoice = findItemById(getInvoices(), $invoiceId);
    if (!$invoice) {
        return '';
    }
    $to = getPatientEmailByName((string) $invoice['patient_name']);
    if ($to === '') {
        return ' (Email not sent: patient has no valid email address.)';
    }
    $res = sendInvoiceEmail($invoiceId, $to);
    if (!$res['ok']) {
        return ' (Email failed: ' . $res['msg'] . ')';
    }
    return !empty($res['demo']) ? ' (Email logged in demo mode: SMTP not configured.)' : ' Invoice emailed to ' . $to . '.';
}

function sendStatementEmail(string $patientId): array
{
    $patient = findItemById(getPatients(), $patientId);
    if (!$patient) {
        return ['ok' => false, 'msg' => 'Patient not found.'];
    }
    $to = trim((string) ($patient['email'] ?? ''));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'msg' => 'Patient has no valid email address.'];
    }

    $portal = getPatientPortalData($patientId);
    $invoices = $portal['invoices'] ?? [];
    $settings = getClinicSettings();
    $clinic = htmlspecialchars((string) $settings['clinic_name']);
    $totalCharges = 0.0;
    $totalPaid = 0.0;
    $rows = '';
    foreach ($invoices as $invoice) {
        $charge = (float) ($invoice['total'] ?? 0) + (float) ($invoice['discount'] ?? 0);
        $paid = strtolower((string) ($invoice['status'] ?? '')) === 'paid' ? (float) ($invoice['total'] ?? 0) : 0.0;
        $totalCharges += $charge;
        $totalPaid += $paid;
        $rows .= '<tr><td style="padding:8px;border:1px solid #e5e7eb">' . htmlspecialchars((string) ($invoice['id'] ?? '')) . '</td>'
            . '<td style="padding:8px;border:1px solid #e5e7eb">' . htmlspecialchars((string) ($invoice['date'] ?? '')) . '</td>'
            . '<td style="padding:8px;border:1px solid #e5e7eb">' . htmlspecialchars((string) ($invoice['notes'] ?? 'Treatment payment')) . '</td>'
            . '<td style="padding:8px;border:1px solid #e5e7eb;text-align:right">' . formatINR($charge) . '</td>'
            . '<td style="padding:8px;border:1px solid #e5e7eb;text-align:right">' . formatINR($paid) . '</td>'
            . '<td style="padding:8px;border:1px solid #e5e7eb">' . htmlspecialchars((string) ($invoice['status'] ?? '')) . '</td></tr>';
    }
    $outstanding = max(0.0, $totalCharges - $totalPaid);
    $subject = 'Patient Statement - ' . $patient['name'] . ' from ' . $settings['clinic_name'];
    $body = '<div style="font-family:Arial,sans-serif;max-width:680px;margin:auto;color:#1f2937">'
        . '<h2 style="color:#0f766e;margin-bottom:4px">' . $clinic . '</h2>'
        . '<p style="margin-top:0;color:#6b7280">' . htmlspecialchars((string) $settings['contact_phone']) . ' | ' . htmlspecialchars((string) $settings['email']) . '</p>'
        . '<p>Dear ' . htmlspecialchars((string) $patient['name']) . ',</p><p>Here is your patient statement.</p>'
        . '<p><strong>Total charges:</strong> ' . formatINR($totalCharges) . ' | <strong>Total paid:</strong> ' . formatINR($totalPaid) . ' | <strong>Outstanding:</strong> ' . formatINR($outstanding) . '</p>'
        . '<table style="border-collapse:collapse;width:100%"><thead><tr><th style="padding:8px;border:1px solid #e5e7eb;background:#f0fdfa;text-align:left">Invoice</th><th style="padding:8px;border:1px solid #e5e7eb;background:#f0fdfa;text-align:left">Date</th><th style="padding:8px;border:1px solid #e5e7eb;background:#f0fdfa;text-align:left">Description</th><th style="padding:8px;border:1px solid #e5e7eb;background:#f0fdfa;text-align:right">Charge</th><th style="padding:8px;border:1px solid #e5e7eb;background:#f0fdfa;text-align:right">Paid</th><th style="padding:8px;border:1px solid #e5e7eb;background:#f0fdfa;text-align:left">Status</th></tr></thead><tbody>' . $rows . '</tbody></table>'
        . '<p>Thank you for choosing ' . $clinic . '.</p></div>';

    $res = smtpSend($to, $subject, $body);
    $status = !$res['ok'] ? 'Failed' : (!empty($res['demo']) ? 'Demo' : 'Sent');
    dbExec('INSERT INTO email_logs (invoice_code,to_email,subject,status,message) VALUES (?,?,?,?,?)', [null, $to, $subject, $status, $res['msg'] ?? '']);
    auditLog('email', 'patient_statement', $patientId, $to . ' - ' . $status);
    return $res;
}
