# Dental Clinic Management Application

This project is a PHP + MySQL dental clinic management system designed for front-desk and administrative workflows.

## Features

- Secure login for admin and reception staff
- Patient registration and basic records
- Appointment scheduling and status tracking
- Treatment catalog with pricing
- Doctor and staff management with salary and consultation-fee tracking
- Payroll reconciliation for doctor payouts and monthly liabilities
- Invoice and payment tracking
- Dashboard and report summaries
- Bootstrap-based responsive interface

## Project structure

- `index.php` — login page
- `dashboard.php` — overview dashboard
- `patients.php` — patient management
- `appointments.php` — appointment booking
- `treatments.php` — treatment pricing catalog
- `doctors.php` — doctor/staff records, salary, and consultation settings
- `payroll.php` — doctor payroll and payout reconciliation
- `billing.php` — invoice management
- `reports.php` — reporting view
- `settings.php` — clinic preferences
- `sql/schema.sql` — MySQL database schema
- `includes/functions.php` — shared logic and demo fallback

## Run locally

1. Start MySQL and create the database.
2. Import the schema from `sql/schema.sql`.
3. Update database credentials in `config.php` if needed.
4. Run the PHP built-in server:

```bash
php -S localhost:8000
```
5. Open `http://localhost:8000` in the browser.

## Demo credentials

- Admin: `admin / admin123`
- Reception: `reception / reception123`

## Notes

- The application includes a built-in demo mode so it can work without a live database during local testing.
- For a full production setup, configure MySQL and use the schema file to create the real tables.
