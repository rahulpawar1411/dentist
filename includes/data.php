<?php

declare(strict_types=1);

/**
 * Data layer — MySQL is the single source of truth.
 * (No session/demo copies. Every page reads and writes the same tables.)
 */

// ---------------------------------------------------------------- helpers

function dbInsert(string $sql, array $params = []): int
{
    $pdo = getConnection();
    if ($pdo === null) {
        return 0;
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $pdo->lastInsertId();
    } catch (Throwable $e) {
        error_log('dbInsert failed: ' . $e->getMessage());
        return 0;
    }
}

/** Next business code like PAT-1001 computed from the DB (safe across sessions/users). */
function nextCode(string $table, string $column, string $prefix): string
{
    $rows = dbRows("SELECT MAX(CAST(SUBSTRING($column, ?) AS UNSIGNED)) AS m FROM $table WHERE $column LIKE ?", [strlen($prefix) + 2, $prefix . '-%']);
    $max = (int) ($rows[0]['m'] ?? 0);
    return $prefix . '-' . (max(1000, $max) + 1);
}

function clean(array $p, string $key, string $default = ''): string
{
    return trim((string) ($p[$key] ?? $default));
}

// ---------------------------------------------------------------- settings (key/value in DB)

function getAllSettings(): array
{
    $out = [];
    foreach (dbRows('SELECT setting_key, setting_value FROM app_settings') as $r) {
        $out[(string) $r['setting_key']] = (string) $r['setting_value'];
    }
    return $out;
}

function saveSettings(array $values): void
{
    foreach ($values as $k => $v) {
        dbExec('INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, is_bool($v) ? ($v ? '1' : '0') : (string) $v]);
    }
}

function getClinicSettings(): array
{
    $s = getAllSettings();
    $bool = static fn (string $k, bool $d): bool => isset($s[$k]) ? $s[$k] === '1' : $d;

    return [
        'clinic_name' => $s['clinic_name'] ?? 'The Golden Tooth',
        'contact_phone' => $s['contact_phone'] ?? '+91 98765 43210',
        'email' => $s['email'] ?? 'hello@smilecareclinic.com',
        'address' => $s['address'] ?? '',
        'reminder_emails' => $bool('reminder_emails', true),
        'auto_billing' => $bool('auto_billing', true),
        'second_reminder_sms' => $bool('second_reminder_sms', false),
        'multi_user_access' => $bool('multi_user_access', true),
        'google_review_url' => $s['google_review_url'] ?? 'https://www.google.com/search?q=dental+clinic+review',
        'invite_after_appointment' => $bool('invite_after_appointment', true),
        'review_active' => $bool('review_active', true),
    ];
}

function saveClinicSettings(array $v): array
{
    saveSettings([
        'clinic_name' => clean($v, 'clinic_name', 'SmileCare Dental Clinic'),
        'contact_phone' => clean($v, 'contact_phone'),
        'email' => clean($v, 'email'),
        'address' => clean($v, 'address'),
        'reminder_emails' => !empty($v['reminder_emails']),
        'auto_billing' => !empty($v['auto_billing']),
        'second_reminder_sms' => !empty($v['second_reminder_sms']),
        'multi_user_access' => !empty($v['multi_user_access']),
    ]);
    auditLog('update', 'app_settings', null, 'clinic settings');
    return getClinicSettings();
}

function getReviewSettings(): array
{
    $s = getClinicSettings();
    return [
        'google_review_url' => $s['google_review_url'],
        'invite_after_appointment' => $s['invite_after_appointment'],
        'review_active' => $s['review_active'],
    ];
}

function saveReviewSettings(array $v): array
{
    saveSettings([
        'google_review_url' => clean($v, 'google_review_url', 'https://www.google.com/search?q=dental+clinic+review'),
        'invite_after_appointment' => !empty($v['invite_after_appointment']),
        'review_active' => !empty($v['review_active']),
    ]);
    auditLog('update', 'app_settings', null, 'review settings');
    return getReviewSettings();
}

// ---------------------------------------------------------------- users / login

function getUsers(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM users ORDER BY id ASC') as $r) {
        $role = (string) ($r['role'] ?? 'reception');
        $stored = json_decode((string) ($r['permissions'] ?? ''), true);
        $stored = is_array($stored) ? array_values(array_intersect($stored, allPermissionKeys())) : [];
        // A user can have custom menu access for himself; otherwise his role decides.
        $perms = $stored !== [] ? $stored : (getRoles()[$role]['permissions'] ?? []);
        $out[] = [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'username' => (string) $r['username'],
            'password' => (string) $r['password_hash'],
            'role' => $role,
            'permissions' => $perms,
            'custom_permissions' => $stored,
        ];
    }
    return $out;
}

/** First run only: create the starter accounts if the users table is empty. Change these passwords in Users page. */
function ensureDefaultUsers(): void
{
    $count = dbRows('SELECT COUNT(*) AS c FROM users');
    if ((int) ($count[0]['c'] ?? 0) > 0) {
        return;
    }
    foreach ([
        ['System Admin', 'admin', 'admin123', 'admin'],
        ['Front Desk', 'reception', 'reception123', 'reception'],
        ['Dr. Olivia Carter', 'doctor', 'doctor123', 'doctor'],
    ] as [$name, $user, $pass, $role]) {
        dbExec('INSERT INTO users (name, username, password_hash, role, permissions) VALUES (?,?,?,?,?)', [$name, $user, password_hash($pass, PASSWORD_DEFAULT), $role, json_encode([])]);
    }
}

function loginUser(string $username, string $password): ?array
{
    ensureDefaultUsers();
    $needle = strtolower(trim($username));
    foreach (getUsers() as $user) {
        if (strtolower($user['username']) === $needle && password_verify($password, $user['password'])) {
            unset($user['password']);
            $user['permissions'] = normalizePermissions($user['permissions']);
            return $user;
        }
    }
    return null;
}

function saveUser(array $p): string
{
    $id = (int) ($p['id'] ?? 0);
    $name = clean($p, 'name');
    $username = clean($p, 'username');
    $role = clean($p, 'role', 'reception');
    $password = (string) ($p['password'] ?? '');

    if ($name === '' || $username === '') {
        return 'Name and username are required.';
    }
    if (!isset(getRoles()[$role])) {
        return 'Invalid role.';
    }
    $dup = dbRows('SELECT id FROM users WHERE LOWER(username)=LOWER(?) AND id<>?', [$username, $id]);
    if ($dup) {
        return 'This username already exists.';
    }

    // Custom access for this particular user (role/designation stays the same).
    $override = !empty($p['override_role_access']);
    $custom = $override ? array_values(array_intersect(normalizePermissions($p['permissions'] ?? []), allPermissionKeys())) : [];
    $json = json_encode($custom);
    if ($id > 0) {
        if ($password !== '') {
            dbExec('UPDATE users SET name=?, username=?, role=?, permissions=?, password_hash=? WHERE id=?', [$name, $username, $role, $json, password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            dbExec('UPDATE users SET name=?, username=?, role=?, permissions=? WHERE id=?', [$name, $username, $role, $json, $id]);
        }
        auditLog('update', 'users', (string) $id, $username);
        return 'User updated successfully.';
    }
    if (strlen($password) < 6) {
        return 'Password must be at least 6 characters for a new user.';
    }
    dbInsert('INSERT INTO users (name, username, password_hash, role, permissions) VALUES (?,?,?,?,?)', [$name, $username, password_hash($password, PASSWORD_DEFAULT), $role, $json]);
    auditLog('create', 'users', null, $username);
    return 'User created successfully.';
}

function deleteUser(int $id): string
{
    $me = currentUser();
    if ($me && (int) ($me['id'] ?? 0) === $id) {
        return 'You cannot delete your own account.';
    }
    $admins = dbRows("SELECT id FROM users WHERE role='admin'");
    $target = dbRows('SELECT role FROM users WHERE id=?', [$id]);
    if (($target[0]['role'] ?? '') === 'admin' && count($admins) <= 1) {
        return 'Cannot delete the last admin.';
    }
    dbExec('DELETE FROM users WHERE id=?', [$id]);
    auditLog('delete', 'users', (string) $id);
    return 'User removed successfully.';
}

// ---------------------------------------------------------------- family / loyalty / feedback

function getFamilyAccounts(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM family_accounts ORDER BY id DESC') as $r) {
        $out[] = [
            'id' => (string) ($r['family_code'] ?? $r['id']),
            'patient_id' => (string) ($r['patient_code'] ?? ''),
            'patient_name' => (string) ($r['patient_name'] ?? ''),
            'guardian_name' => (string) ($r['guardian_name'] ?? ''),
            'relationship' => (string) ($r['relationship'] ?? ''),
            'permissions' => (string) ($r['permissions'] ?? ''),
            'status' => (string) ($r['status'] ?? 'Active'),
        ];
    }
    return $out;
}

function createFamilyAccount(array $p): bool
{
    $patient = findItemById(getPatients(), clean($p, 'patient_id'));
    if (!$patient || clean($p, 'guardian_name') === '') {
        return false;
    }
    $code = nextCode('family_accounts', 'family_code', 'FA');
    $id = dbInsert('INSERT INTO family_accounts (family_code, patient_code, patient_name, guardian_name, relationship, permissions, status) VALUES (?,?,?,?,?,?,?)', [$code, $patient['id'], $patient['name'], clean($p, 'guardian_name'), clean($p, 'relationship'), clean($p, 'permissions', 'View appointments and invoices'), 'Active']);
    auditLog('create', 'family_accounts', $code, $patient['name']);
    return $id > 0;
}

function deleteFamilyAccount(string $code): void
{
    dbExec('DELETE FROM family_accounts WHERE family_code=?', [$code]);
    auditLog('delete', 'family_accounts', $code);
}

function getLoyaltyAccounts(): array
{
    return dbRows('SELECT * FROM loyalty_accounts ORDER BY id DESC');
}

function getFeedbackEntries(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM feedback ORDER BY id DESC') as $r) {
        $out[] = [
            'id' => (string) ($r['feedback_code'] ?? $r['id']),
            'patient_id' => (string) ($r['patient_code'] ?? ''),
            'patient_name' => (string) ($r['patient_name'] ?? ''),
            'rating' => (int) ($r['rating'] ?? 0),
            'comment' => (string) ($r['comment'] ?? ''),
            'status' => (string) ($r['status'] ?? 'New'),
            'created_at' => (string) ($r['created_at'] ?? ''),
        ];
    }
    return $out;
}

function createFeedback(array $p): bool
{
    $patient = findItemById(getPatients(), clean($p, 'patient_id'));
    if (!$patient) {
        return false;
    }
    $rating = max(1, min(5, (int) ($p['rating'] ?? 5)));
    $code = nextCode('feedback', 'feedback_code', 'FB');
    $id = dbInsert('INSERT INTO feedback (feedback_code, patient_code, patient_name, rating, comment, status) VALUES (?,?,?,?,?,?)', [$code, $patient['id'], $patient['name'], $rating, clean($p, 'comment'), 'New']);
    auditLog('create', 'feedback', $code, $patient['name']);
    return $id > 0;
}

// ---------------------------------------------------------------- readers

function getPatients(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM patients ORDER BY id ASC') as $r) {
        $out[] = [
            'id' => (string) ($r['patient_code'] ?? $r['id']),
            'name' => (string) ($r['name'] ?? ''),
            'phone' => (string) ($r['phone'] ?? ''),
            'email' => (string) ($r['email'] ?? ''),
            'dob' => (string) ($r['dob'] ?? ''),
            'gender' => (string) ($r['gender'] ?? 'Other'),
            'emergency_contact' => (string) ($r['emergency_contact'] ?? ''),
            'allergies' => (string) ($r['allergies'] ?? ''),
            'medical_history' => (string) ($r['medical_history'] ?? ''),
            'notes' => (string) ($r['notes'] ?? ''),
            'status' => (string) ($r['status'] ?? 'Active'),
        ];
    }
    return $out;
}

function getDoctors(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM doctors ORDER BY id ASC') as $r) {
        $out[] = [
            'id' => (int) $r['id'],
            'name' => (string) ($r['name'] ?? ''),
            'specialty' => (string) ($r['specialty'] ?? ''),
            'status' => (string) ($r['status'] ?? 'Available'),
            'base_salary' => (float) ($r['base_salary'] ?? 0),
            'consultation_fee' => (float) ($r['consultation_fee'] ?? 0),
            'commission_percent' => (float) ($r['commission_percent'] ?? 0),
        ];
    }
    return $out;
}

function getAppointments(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM appointments ORDER BY appointment_date ASC, start_time ASC') as $r) {
        $out[] = [
            'id' => (string) ($r['appt_code'] ?? ('APT-' . $r['id'])),
            'patient_id' => (string) ($r['patient_code'] ?? ''),
            'patient_name' => (string) ($r['patient_name'] ?? ''),
            'doctor' => (string) ($r['doctor_name'] ?? ''),
            'date' => (string) ($r['appointment_date'] ?? ''),
            'time' => substr((string) ($r['start_time'] ?? ''), 0, 5),
            'type' => (string) ($r['visit_type'] ?? 'Consultation'),
            'status' => (string) ($r['status'] ?? 'Pending'),
            'treatment_name' => (string) ($r['treatment_name'] ?? ''),
            'medications' => (string) ($r['medications'] ?? ''),
            'notes' => (string) ($r['notes'] ?? ''),
        ];
    }
    return $out;
}

function getTreatments(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM treatments ORDER BY id ASC') as $r) {
        $out[] = [
            'id' => (string) ($r['treatment_code'] ?? ('TX-' . $r['id'])),
            'name' => (string) ($r['name'] ?? ''),
            'category' => (string) ($r['category'] ?? 'General'),
            'duration' => (string) ($r['duration'] ?? '30 mins'),
            'price' => (float) ($r['price'] ?? 0),
            'status' => (string) ($r['status'] ?? 'Available'),
        ];
    }
    return $out;
}

function getInvoices(): array
{
    $out = [];
    foreach (dbRows('SELECT * FROM invoices ORDER BY invoice_date DESC, id DESC') as $r) {
        $out[] = [
            'id' => (string) ($r['invoice_code'] ?? ('INV-' . $r['id'])),
            'patient_name' => (string) ($r['patient_name'] ?? ''),
            'date' => (string) ($r['invoice_date'] ?? ''),
            'total' => (float) ($r['total'] ?? 0),
            'discount' => (float) ($r['discount'] ?? 0),
            'status' => (string) ($r['status'] ?? 'Pending'),
            'payment_method' => (string) ($r['payment_method'] ?? 'Cash'),
            'notes' => (string) ($r['notes'] ?? ''),
        ];
    }
    return $out;
}

// ---------------------------------------------------------------- patients

function createPatient(array $p): array
{
    $patient = [
        'id' => nextCode('patients', 'patient_code', 'PAT'),
        'name' => clean($p, 'name'),
        'phone' => clean($p, 'phone'),
        'email' => clean($p, 'email'),
        'dob' => clean($p, 'dob') ?: null,
        'gender' => clean($p, 'gender') ?: 'Other',
        'emergency_contact' => clean($p, 'emergency_contact'),
        'allergies' => clean($p, 'allergies'),
        'medical_history' => clean($p, 'medical_history'),
        'notes' => clean($p, 'notes'),
        'status' => clean($p, 'status', 'Active'),
    ];
    dbInsert('INSERT INTO patients (patient_code,name,phone,email,dob,gender,emergency_contact,allergies,medical_history,notes,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)', array_values($patient));
    auditLog('create', 'patients', $patient['id'], $patient['name']);
    return $patient;
}

function updatePatient(string $id, array $p): bool
{
    $old = findItemById(getPatients(), $id);
    $u = [
        clean($p, 'name'), clean($p, 'phone'), clean($p, 'email'), clean($p, 'dob') ?: null, clean($p, 'gender') ?: 'Other',
        clean($p, 'emergency_contact'), clean($p, 'allergies'), clean($p, 'medical_history'), clean($p, 'notes'), clean($p, 'status', 'Active'), $id,
    ];
    $ok = dbExec('UPDATE patients SET name=?,phone=?,email=?,dob=?,gender=?,emergency_contact=?,allergies=?,medical_history=?,notes=?,status=? WHERE patient_code=?', $u);
    if ($ok && $old && $old['name'] !== $u[0]) {
        // keep denormalised names in sync
        dbExec('UPDATE appointments SET patient_name=? WHERE patient_code=?', [$u[0], $id]);
        dbExec('UPDATE invoices SET patient_name=? WHERE patient_name=?', [$u[0], $old['name']]);
        dbExec('UPDATE family_accounts SET patient_name=? WHERE patient_code=?', [$u[0], $id]);
        dbExec('UPDATE feedback SET patient_name=? WHERE patient_code=?', [$u[0], $id]);
        dbExec('UPDATE loyalty_accounts SET patient_name=? WHERE patient_code=? OR patient_name=?', [$u[0], $id, $old['name']]);
    }
    auditLog('update', 'patients', $id, $u[0]);
    return $ok;
}

function deletePatient(string $id): bool
{
    $ok = dbExec('DELETE FROM patients WHERE patient_code=?', [$id]);
    dbExec('DELETE FROM appointments WHERE patient_code=?', [$id]);
    dbExec('DELETE FROM family_accounts WHERE patient_code=?', [$id]);
    auditLog('delete', 'patients', $id);
    return $ok;
}

// ---------------------------------------------------------------- appointments

function appointmentValues(array $p): array
{
    $doctorName = clean($p, 'doctor');
    $doctorId = null;
    foreach (getDoctors() as $d) {
        if ($d['name'] === $doctorName) {
            $doctorId = $d['id'];
            break;
        }
    }
    return [
        clean($p, 'patient_id'), clean($p, 'patient_name'), $doctorId, $doctorName,
        clean($p, 'date', date('Y-m-d')), clean($p, 'time', '09:00'), clean($p, 'type', 'Consultation'),
        clean($p, 'treatment_name'), clean($p, 'medications'), clean($p, 'status', 'Pending'), clean($p, 'notes'),
    ];
}

function createAppointment(array $p): array
{
    $code = nextCode('appointments', 'appt_code', 'APT');
    $v = appointmentValues($p);
    dbInsert('INSERT INTO appointments (appt_code, patient_code, patient_name, doctor_id, doctor_name, appointment_date, start_time, visit_type, treatment_name, medications, status, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', array_merge([$code], $v));
    auditLog('create', 'appointments', $code, $v[1]);
    return [
        'id' => $code, 'patient_id' => $v[0], 'patient_name' => $v[1], 'doctor' => $v[3], 'date' => $v[4], 'time' => $v[5],
        'type' => $v[6], 'treatment_name' => $v[7], 'medications' => $v[8], 'status' => $v[9], 'notes' => $v[10],
    ];
}

function updateAppointment(string $id, array $p): bool
{
    $v = appointmentValues($p);
    $ok = dbExec('UPDATE appointments SET patient_code=?,patient_name=?,doctor_id=?,doctor_name=?,appointment_date=?,start_time=?,visit_type=?,treatment_name=?,medications=?,status=?,notes=? WHERE appt_code=?', array_merge($v, [$id]));
    auditLog('update', 'appointments', $id, $v[1]);
    return $ok;
}

function deleteAppointment(string $id): bool
{
    $ok = dbExec('DELETE FROM appointments WHERE appt_code=?', [$id]);
    auditLog('delete', 'appointments', $id);
    return $ok;
}

// ---------------------------------------------------------------- treatments

function createTreatment(array $p): array
{
    $t = [
        'id' => nextCode('treatments', 'treatment_code', 'TX'),
        'name' => clean($p, 'name'),
        'category' => clean($p, 'category', 'General'),
        'duration' => clean($p, 'duration', '30 mins'),
        'price' => (float) ($p['price'] ?? 0),
        'status' => clean($p, 'status', 'Available'),
    ];
    dbInsert('INSERT INTO treatments (treatment_code,name,category,duration,price,status) VALUES (?,?,?,?,?,?)', array_values($t));
    auditLog('create', 'treatments', $t['id'], $t['name']);
    return $t;
}

function updateTreatment(string $id, array $p): bool
{
    $ok = dbExec('UPDATE treatments SET name=?,category=?,duration=?,price=?,status=? WHERE treatment_code=?', [clean($p, 'name'), clean($p, 'category', 'General'), clean($p, 'duration', '30 mins'), (float) ($p['price'] ?? 0), clean($p, 'status', 'Available'), $id]);
    auditLog('update', 'treatments', $id, clean($p, 'name'));
    return $ok;
}

function deleteTreatment(string $id): bool
{
    $ok = dbExec('DELETE FROM treatments WHERE treatment_code=?', [$id]);
    auditLog('delete', 'treatments', $id);
    return $ok;
}

// ---------------------------------------------------------------- invoices

function createInvoice(array $p): array
{
    $discount = max(0.0, (float) ($p['discount'] ?? 0));
    $gross = max(0.0, (float) ($p['total'] ?? 0));
    $inv = [
        'id' => nextCode('invoices', 'invoice_code', 'INV'),
        'patient_name' => clean($p, 'patient_name'),
        'date' => clean($p, 'date', date('Y-m-d')),
        'total' => max(0.0, $gross - $discount),
        'discount' => $discount,
        'status' => clean($p, 'status', 'Pending'),
        'payment_method' => clean($p, 'payment_method', 'Cash'),
        'notes' => clean($p, 'notes'),
    ];
    dbInsert('INSERT INTO invoices (invoice_code,patient_name,invoice_date,total,discount,status,payment_method,notes) VALUES (?,?,?,?,?,?,?,?)', array_values($inv));
    auditLog('create', 'invoices', $inv['id'], $inv['patient_name']);
    return $inv;
}

// ---------------------------------------------------------------- doctors

function createDoctor(array $p): array
{
    $d = [
        'name' => clean($p, 'name'),
        'specialty' => clean($p, 'specialty'),
        'status' => clean($p, 'status', 'Available'),
        'base_salary' => (float) ($p['base_salary'] ?? 0),
        'consultation_fee' => (float) ($p['consultation_fee'] ?? 0),
        'commission_percent' => (float) ($p['commission_percent'] ?? 0),
    ];
    $d['id'] = dbInsert('INSERT INTO doctors (name,specialty,status,base_salary,consultation_fee,commission_percent) VALUES (?,?,?,?,?,?)', array_values($d));
    auditLog('create', 'doctors', (string) $d['id'], $d['name']);
    return $d;
}

function updateDoctor(string $id, array $p): bool
{
    $old = findDoctorById($id);
    $name = clean($p, 'name');
    $ok = dbExec('UPDATE doctors SET name=?,specialty=?,status=?,base_salary=?,consultation_fee=?,commission_percent=? WHERE id=?', [$name, clean($p, 'specialty'), clean($p, 'status', 'Available'), (float) ($p['base_salary'] ?? 0), (float) ($p['consultation_fee'] ?? 0), (float) ($p['commission_percent'] ?? 0), (int) $id]);
    if ($ok && $old && $old['name'] !== $name) {
        dbExec('UPDATE appointments SET doctor_name=? WHERE doctor_id=? OR doctor_name=?', [$name, (int) $id, $old['name']]);
    }
    auditLog('update', 'doctors', $id, $name);
    return $ok;
}

function deleteDoctor(string $id): bool
{
    $ok = dbExec('DELETE FROM doctors WHERE id=?', [(int) $id]);
    auditLog('delete', 'doctors', $id);
    return $ok;
}

function markInvoicePaid(string $code, string $method = ''): bool
{
    $inv = findItemById(getInvoices(), $code);
    if (!$inv) {
        return false;
    }
    $ok = dbExec('UPDATE invoices SET status=?, payment_method=COALESCE(NULLIF(?, ""), payment_method) WHERE invoice_code=?', ['Paid', $method, $code]);
    auditLog('update', 'invoices', $code, 'marked Paid');
    return $ok;
}

// ---------------------------------------------------------------- roles (master)

function saveRole(string $key, string $label, array $permissions): string
{
    $label = trim($label);
    if ($label === '') {
        return 'Role name is required.';
    }
    $valid = allPermissionKeys();
    $permissions = array_values(array_intersect($valid, normalizePermissions($permissions)));
    $roles = getRoles(true);

    if ($key === '') {
        $key = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '_', $label), '_'));
        if ($key === '') {
            return 'Invalid role name.';
        }
        if (isset($roles[$key])) {
            return 'A role with this name already exists.';
        }
        dbExec('INSERT INTO roles (role_key, label, permissions, is_system) VALUES (?,?,?,0)', [$key, $label, json_encode($permissions)]);
        getRoles(true);
        auditLog('create', 'roles', $key, $label);
        return 'Role created successfully.';
    }
    if (!isset($roles[$key])) {
        return 'Role not found.';
    }
    if ($key === 'admin') {
        return 'Admin role always has access to every menu and cannot be changed.';
    }
    dbExec('UPDATE roles SET label=?, permissions=? WHERE role_key=?', [$label, json_encode($permissions), $key]);
    getRoles(true);
    auditLog('update', 'roles', $key, $label . ': ' . implode(',', $permissions));
    return 'Role updated successfully.';
}

function deleteRole(string $key): string
{
    $roles = getRoles(true);
    if (!isset($roles[$key])) {
        return 'Role not found.';
    }
    if (!empty($roles[$key]['system'])) {
        return 'Built-in roles cannot be deleted.';
    }
    $used = dbRows('SELECT COUNT(*) AS c FROM users WHERE role=?', [$key]);
    if ((int) ($used[0]['c'] ?? 0) > 0) {
        return 'This role is assigned to users. Change those users first.';
    }
    dbExec('DELETE FROM roles WHERE role_key=?', [$key]);
    getRoles(true);
    auditLog('delete', 'roles', $key);
    return 'Role removed successfully.';
}

function countUsersByRole(): array
{
    $out = [];
    foreach (dbRows('SELECT role, COUNT(*) AS c FROM users GROUP BY role') as $r) {
        $out[(string) $r['role']] = (int) $r['c'];
    }
    return $out;
}