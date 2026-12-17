# Integrated College Management and Student Services Portal (Role-Based ERP)

**Institution:** Jyothy Institute of Technology, Bengaluru  
**Academic Year:** 2026–27  
**Course:** Advanced Web Application Development  
**Technology Stack:** HTML5, CSS3, JavaScript, jQuery 3.7, AJAX, Bootstrap 5, Core PHP 8.0+ (PDO & Sessions), MySQL 8.0+

---

## 1. Role-Based Architecture

The portal enforces strict server-side Role-Based Access Control (RBAC) across three separated access levels:

1. **Public Admission Portal (`/`, `/admission.php`, `/check-status.php`)**
   - Displays institutional details, course catalog, and annual fee structures.
   - Allows prospective applicants to submit online admission applications (`Pending` status, no student account created until Admin approval).
   - Provides a verified Application Status Checker (requires Application Number + Date of Birth).
2. **Administrator Portal (`/admin-login.php`, `/admin/*`)**
   - Predefined administrator account (no public registration).
   - Protected by `requireAdmin()` middleware on every page and backend API endpoint.
   - Modules:
     - **Admin Dashboard** (`admin/dashboard.php`): Real-time institutional KPIs across Students, Admissions, Fee Collections, Pending Verifications, Leaves, and Examinations.
     - **Admission Management** (`admin/admissions.php`): Search/filter applications, inspect dossiers, approve applications (atomically provisioning `Students` + `StudentProfiles` + unique Register Number + temporary password), mark Under Review, or reject.
     - **Student Management** (`admin/students.php`): Search, view, add, edit, update course/semester, activate/deactivate accounts, and reset student passwords.
     - **Fee Management & Payment Verification** (`admin/fees.php`): Configure `FeeStructures`, verify/reject simulated student payments, inspect student balances, and record `FeeAdjustments`.
     - **Examination Management** (`admin/examinations.php`): Create exams, manage schedules & lifecycle statuses (`Not Scheduled` -> `Results Published`), enter student marks, and publish official results.
     - **Leave Management** (`admin/leaves.php`): Review, approve, or reject leave requests with administrative remarks.
     - **Reports & Analytics** (`admin/reports.php`): 7 live operational SQL reports with print support.
3. **Student Portal (`/login.php`, `/student/*`)**
   - Separate credential login (`Register Number` or `Email` + `Password`), protected by `requireStudent()` middleware.
   - Queries strictly use the authenticated session's `student_id`.
   - Modules: Dashboard (`student/dashboard.php`), Profile (`student/profile.php`), Fee Details & Simulated Payment (`student/fees.php` + `student/receipt.php`), Examinations & Published Results (`student/examinations.php` — unpublished results are strictly hidden), Leave Application (`student/leave.php`), and Status & History (`student/status.php`).

---

## 2. Default Credentials

- **Administrator Login (`admin-login.php`):**
  - Username: `admin` (or Email `admin@jyothyit.ac.in`)
  - Password: `Admin@123`
- **Seeded Demo Student Login (`login.php`):**
  - Register No: `1JT26CS001` (or `aarav.sharma@jyothyit.ac.in`) | Password: `Student@123`
  - Register No: `1JT26AI014` (or `ananya.rao@jyothyit.ac.in`) | Password: `Student@123`

---

## 3. Database Setup & Non-Destructive Migration

- **Fresh Installation:** Import `database/college_management.sql` into MySQL 8.0+ / phpMyAdmin.
- **Upgrading an Existing Database:** Import or run `database/migrate_rbac.sql` to add `Admins`, `FeeStructures`, `FeeAdjustments`, `Examinations`, `ExaminationResults`, and new review/verification columns non-destructively while preserving all existing records.

### Local Installation (XAMPP / WAMP / Laragon)
1. Copy `college-portal/` into `htdocs/` (or `www/`).
2. Start **Apache** and **MySQL**.
3. Import `database/college_management.sql` via `http://localhost/phpmyadmin`.
4. Configure credentials in `config/database.php` (or create `config/local.php` if `root` has a password).
5. Open `http://localhost/college-portal/`.

### Cloud Deployment
1. Provision Apache/PHP 8.0+ (with `pdo_mysql`, `mbstring`, `session`) and MySQL 8.0+.
2. Import `database/college_management.sql` into your cloud MySQL database.
3. Set environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (or configure `config/local.php`).
4. Set directory permissions to `755` and files to `644`, enable HTTPS, and verify Public, Student, and Admin login flows.
