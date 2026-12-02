CREATE DATABASE IF NOT EXISTS dentist;
USE dentist;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(40) NOT NULL DEFAULT 'admin',
    permissions TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_code VARCHAR(25) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(120) DEFAULT NULL,
    dob DATE DEFAULT NULL,
    gender ENUM('Male','Female','Other') DEFAULT 'Other',
    emergency_contact VARCHAR(30) DEFAULT NULL,
    allergies TEXT NULL,
    medical_history TEXT NULL,
    notes TEXT,
    status ENUM('Active','Follow-up','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    specialty VARCHAR(120) DEFAULT NULL,
    status ENUM('Available','Busy','On leave') DEFAULT 'Available',
    base_salary DECIMAL(10,2) DEFAULT 0,
    consultation_fee DECIMAL(10,2) DEFAULT 0,
    commission_percent DECIMAL(5,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appt_code VARCHAR(25) NULL UNIQUE,
    patient_id INT NULL,
    patient_code VARCHAR(25) NULL,
    patient_name VARCHAR(120) NULL,
    doctor_id INT NULL,
    doctor_name VARCHAR(120) NULL,
    appointment_date DATE NULL,
    start_time TIME NULL,
    visit_type VARCHAR(80) NULL,
    treatment_name VARCHAR(120) NULL,
    medications TEXT NULL,
    status ENUM('Pending','Confirmed','Completed','Checked-in','In-Progress','Cancelled','No-Show') DEFAULT 'Pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS treatments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    treatment_code VARCHAR(25) NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(80) DEFAULT NULL,
    duration VARCHAR(40) DEFAULT '30 mins',
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('Available','Popular','Seasonal') DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_code VARCHAR(25) NULL UNIQUE,
    patient_id INT NULL,
    patient_name VARCHAR(120) NULL,
    invoice_date DATE NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount DECIMAL(10,2) DEFAULT 0,
    status ENUM('Pending','Paid','Partially Paid','Refunded') DEFAULT 'Pending',
    payment_method VARCHAR(60) DEFAULT 'Cash',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(120) NULL,
    action VARCHAR(80) NOT NULL,
    table_name VARCHAR(60) NULL,
    record_id VARCHAR(60) NULL,
    details TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS family_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    family_code VARCHAR(25) NULL UNIQUE,
    patient_code VARCHAR(25) NULL,
    patient_name VARCHAR(120) NULL,
    guardian_name VARCHAR(120) NULL,
    relationship VARCHAR(60) NULL,
    permissions TEXT NULL,
    status VARCHAR(30) DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    feedback_code VARCHAR(25) NULL UNIQUE,
    patient_code VARCHAR(25) NULL,
    patient_name VARCHAR(120) NULL,
    rating INT DEFAULT 5,
    comment TEXT NULL,
    status VARCHAR(30) DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS doctor_schedules (id INT AUTO_INCREMENT PRIMARY KEY, doctor_id INT NOT NULL, day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL, start_time TIME NOT NULL DEFAULT '10:00:00', end_time TIME NOT NULL DEFAULT '18:00:00', lunch_start TIME NULL DEFAULT '13:00:00', lunch_end TIME NULL DEFAULT '14:00:00');
CREATE TABLE IF NOT EXISTS doctor_leaves (id INT AUTO_INCREMENT PRIMARY KEY, doctor_id INT NOT NULL, leave_date DATE NOT NULL, reason VARCHAR(255) NULL);
CREATE TABLE IF NOT EXISTS clinic_holidays (id INT AUTO_INCREMENT PRIMARY KEY, holiday_date DATE NOT NULL UNIQUE, title VARCHAR(120) NULL);
CREATE TABLE IF NOT EXISTS dental_chart (id INT AUTO_INCREMENT PRIMARY KEY, patient_code VARCHAR(25) NOT NULL, tooth_no VARCHAR(10) NOT NULL, `condition` VARCHAR(80) DEFAULT 'Healthy', notes TEXT NULL, doctor_name VARCHAR(120) NULL, chart_date DATE NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS prescriptions (id INT AUTO_INCREMENT PRIMARY KEY, patient_code VARCHAR(25) NOT NULL, medicine VARCHAR(150) NOT NULL, dosage VARCHAR(80) NULL, frequency VARCHAR(80) NULL, duration VARCHAR(80) NULL, instructions TEXT NULL, doctor_name VARCHAR(120) NULL, status ENUM('Draft','Approved') DEFAULT 'Approved', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS documents (id INT AUTO_INCREMENT PRIMARY KEY, patient_code VARCHAR(25) NOT NULL, file_name VARCHAR(255) NULL, file_type VARCHAR(60) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS loyalty_accounts (id INT AUTO_INCREMENT PRIMARY KEY, loyalty_code VARCHAR(25) NULL UNIQUE, patient_code VARCHAR(25) NULL, patient_name VARCHAR(120) NULL, referral_source VARCHAR(120) NULL, points INT DEFAULT 0, status VARCHAR(30) DEFAULT 'Active', reward_earned DECIMAL(10,2) DEFAULT 0, reward_redeemed DECIMAL(10,2) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS inventory (id INT AUTO_INCREMENT PRIMARY KEY, item_name VARCHAR(150) NOT NULL, stock INT DEFAULT 0, supplier VARCHAR(120) NULL, expiry_date DATE NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS roles (role_key VARCHAR(40) PRIMARY KEY, label VARCHAR(80) NOT NULL, permissions TEXT NULL, is_system TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS app_settings (setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS email_settings (id INT AUTO_INCREMENT PRIMARY KEY, smtp_host VARCHAR(120) DEFAULT 'smtp.gmail.com', smtp_port INT DEFAULT 587, smtp_user VARCHAR(120) DEFAULT '', smtp_pass VARCHAR(255) DEFAULT '', from_email VARCHAR(120) DEFAULT '', from_name VARCHAR(120) DEFAULT 'Dental Clinic', encryption VARCHAR(20) DEFAULT 'tls', updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS email_logs (id INT AUTO_INCREMENT PRIMARY KEY, invoice_code VARCHAR(25) NULL, to_email VARCHAR(120) NULL, subject VARCHAR(255) NULL, status VARCHAR(30) DEFAULT 'Demo', message TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

-- Default users (admin/reception/doctor) are created automatically on first login page load (see ensureDefaultUsers() in includes/data.php).

INSERT INTO patients (patient_code,name,phone,email,dob,gender,notes,status) VALUES
('PAT-1001','Aisha Khan','+1 555 102 5520','aisha.khan@example.com','1992-04-15','Female','Requires whitening consultation.','Active'),
('PAT-1002','Daniel Brooks','+1 555 204 9901','daniel.b@example.com','1985-09-11','Male','History of gum sensitivity.','Follow-up'),
('PAT-1003','Maria Lopez','+1 555 874 2240','maria.lopez@example.com','1978-02-08','Female','Needs root canal review.','Active')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO doctors (name,specialty,status,base_salary,consultation_fee,commission_percent) VALUES
('Dr. Olivia Carter','Orthodontics','Available',85000,1200,15),
('Dr. Thomas Reed','Restorative Dentistry','Available',92000,1500,18),
('Dr. Grace Miller','Cosmetic Dentistry','On leave',88000,1400,16)
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO treatments (treatment_code,name,category,duration,price,status) VALUES
('TX-1001','Teeth Whitening','Cosmetic','60 mins',450.00,'Available'),
('TX-1002','Root Canal Therapy','Endodontic','90 mins',680.00,'Available'),
('TX-1003','Dental Cleaning','Preventive','45 mins',120.00,'Popular')
ON DUPLICATE KEY UPDATE name=name;
