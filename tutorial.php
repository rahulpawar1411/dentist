<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Clinic workflow tutorial</h2>
        <p class="text-muted mb-0">Complete guide to using the dental clinic management system from daily operations to reporting and user roles.</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-primary">Back to dashboard</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="logo-badge">1</div>
                    <div>
                        <h4 class="mb-1">Start with the patient journey</h4>
                        <p class="text-muted mb-0">The clinic workflow begins with registration, moves through appointment scheduling, treatment planning, billing, and ends with full history tracking and reports.</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                            <span class="badge bg-primary mb-2">Step 1</span>
                            <h5>Register the patient</h5>
                            <p class="text-muted mb-0">Open <strong>Patients</strong> and add the patient name, contact number, email, DOB, and notes. This keeps all future appointments and treatment history linked to the same record.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                            <span class="badge bg-success mb-2">Step 2</span>
                            <h5>Book the appointment</h5>
                            <p class="text-muted mb-0">Use <strong>Appointments</strong> to schedule visits. You can work from the list view or the calendar view to check bookings and available doctor slots.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                            <span class="badge bg-warning text-dark mb-2">Step 3</span>
                            <h5>Create treatment and pricing</h5>
                            <p class="text-muted mb-0">In <strong>Treatments</strong>, define clinic services such as consultation, cleaning, whitening, veneer, root canal, and all service costs in INR.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                            <span class="badge bg-info text-dark mb-2">Step 4</span>
                            <h5>Record visit details</h5>
                            <p class="text-muted mb-0">During each appointment, store the treatment performed, medicines used, doctor notes, and the status of the visit so patient history remains complete.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                            <span class="badge bg-secondary mb-2">Step 5</span>
                            <h5>Generate billing</h5>
                            <p class="text-muted mb-0">Use <strong>Billing</strong> to raise invoices, track payment status, and review totals for each patient and treatment plan.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                            <span class="badge bg-dark mb-2">Step 6</span>
                            <h5>Review and export reports</h5>
                            <p class="text-muted mb-0">Open <strong>Reports</strong> to filter by doctor, patient, date range, payment type, and export professional PDF or Excel-style data for review.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="mb-3">Quick operational checklist</h5>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item px-0">✅ Login using the correct role</li>
                    <li class="list-group-item px-0">✅ Add a new patient record</li>
                    <li class="list-group-item px-0">✅ Book an appointment using list or calendar</li>
                    <li class="list-group-item px-0">✅ Add treatment and pricing details</li>
                    <li class="list-group-item px-0">✅ Record doctor notes and medicines</li>
                    <li class="list-group-item px-0">✅ Raise invoice and monitor payment status</li>
                    <li class="list-group-item px-0">✅ View patient history and follow-up visits</li>
                    <li class="list-group-item px-0">✅ Generate reports and export data</li>
                    <li class="list-group-item px-0">✅ Configure clinic and review settings</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h4 class="mb-4">How each major module works</h4>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Dashboard</h6>
                            <p class="text-muted mb-0">See an overview of patient count, appointment flow, monthly revenue, and pending follow-ups for the clinic.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Patients</h6>
                            <p class="text-muted mb-0">Manage personal data, visit notes, treatment history, medicines, and previous appointments in one central record.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Appointments</h6>
                            <p class="text-muted mb-0">Schedule bookings and track visits in both list and calendar formats, which helps clinic staff manage daily operations efficiently.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Treatments</h6>
                            <p class="text-muted mb-0">Create or edit treatment names, duration, procedure type, and pricing in Indian Rupees to maintain a clean service catalog.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Doctors</h6>
                            <p class="text-muted mb-0">Add doctor profiles, consultation fees, salaries, specializations, and other working details used by payroll and reports.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Payroll</h6>
                            <p class="text-muted mb-0">View doctor earnings, consultation revenue, salary deduction, and net payable totals in a structured pay summary.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Billing</h6>
                            <p class="text-muted mb-0">Create invoices, monitor payment collection, handle pending balances, and track patient financial records.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Reports</h6>
                            <p class="text-muted mb-0">Apply filters for doctor, patient, payment status, and date range, then export professional reports for auditing and review.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Users & roles</h6>
                            <p class="text-muted mb-0">Create user accounts, assign roles, and control what each person can access across the clinic system.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Portal</h6>
                            <p class="text-muted mb-0">Patients can review their history, appointments, and profile information through the patient portal section.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Family accounts</h6>
                            <p class="text-muted mb-0">Link family members and manage access for shared patient records and family-linked dental management.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="text-primary">Feedback & review</h6>
                            <p class="text-muted mb-0">Collect patient feedback and manage review settings to improve online reputation and satisfaction rates.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="alert alert-info rounded-4 border-0 shadow-sm">
            <h5 class="alert-heading">Example end-to-end workflow</h5>
            <p class="mb-2">A patient calls the clinic, is registered in <strong>Patients</strong>, a consultation is booked in <strong>Appointments</strong>, treatment and medicines are added during the visit, the invoice is raised in <strong>Billing</strong>, and the full record remains available in <strong>Patient history</strong> for future follow-ups and reports.</p>
            <p class="mb-0">This helps the front desk, doctors, administrators, and managers work in a structured and organized way across the complete dental workflow.</p>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
