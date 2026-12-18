# Shared Hosting & Production Deployment Guide

This guide covers deploying the portal to standard PHP shared hosting (**InfinityFree**, **000webhost-style**, **Hostinger**, or any **cPanel** Apache/PHP 8.1+ host) as well as **Docker / Cloud PaaS** (**Render**, **Railway**, **Fly.io**, or **AWS/DigitalOcean**).

---

## 1. Pre-Deployment Checklist
- Hosting supports **PHP 8.1+** with `pdo_mysql`, `mbstring`, and `openssl` enabled.
- SSL certificate (HTTPS) is provisioned for your domain.
- You have changed all demo account passwords in `database.sql` or immediately after first login.

---

## 2. Step-by-Step Deployment

### Step 1: Create MySQL Database
1. Log in to your hosting control panel (cPanel / VistaPanel) and open **MySQL Databases**.
2. Create a new database (e.g., `epiz_12345_college`).
3. Create a database user with a strong password and grant **ALL PRIVILEGES** on that database.
4. Note down the **MySQL Hostname** (often *not* `localhost` on InfinityFree—check the panel, e.g., `sql205.infinityfree.com`), **Database Name**, **Username**, and **Password**.

### Step 2: Import the Schema (`database/database_shared_hosting.sql`)
1. Open **phpMyAdmin** from the control panel and select your newly created database.
2. **Important for Shared Hosting**: Most shared hosts disallow `CREATE DATABASE` inside phpMyAdmin imports. Import the pre-cleaned [`database/database_shared_hosting.sql`](../database/database_shared_hosting.sql) directly (it has `CREATE DATABASE` and `USE` removed for one-click shared-hosting import).
3. Verify all **30 normalized tables** (`users`, `admin_users`, `departments`, `courses`, `fee_structures`, `students`, `student_profiles`, `admissions`, `fee_payments`, `leave_applications`, `notifications`, `admission_documents`, `admin_audit_logs`, `course_timetable`, `student_attendance`, `campus_notices`, `support_tickets`, `student_attendance_logs`, `academic_events`, `student_results`, `library_books`, `library_issues`, `teachers`, `management_users`, `teacher_subjects`, `assignments`, `assignment_submissions`, `staff_payroll`, `student_scholarships`, `campus_expenses`) appear cleanly.

### Step 3: Upload Application Files
1. Upload the project files into `htdocs/` or `public_html/` via **File Manager** or **FTP (FileZilla)**.
2. Ensure `.htaccess` is uploaded (enable "Show Hidden Files" in File Manager/FTP).

### Step 4: Configure `.env`
Create a file named `.env` in the root directory (next to `index.php`) with your production values:
```ini
APP_ENV=production
APP_URL=https://yourdomain.com

COLLEGE_NAME="Vanguard Institute of Technology"
COLLEGE_SHORT="VIT Campus Portal"

DB_HOST=your_mysql_host
DB_PORT=3306
DB_NAME=your_database_name
DB_USER=your_database_user
DB_PASS=your_strong_database_password

SESSION_LIFETIME=1800
```
> `.htaccess` blocks HTTP access to `.env`, `/config`, `/includes`, `/logs`, `/database`, `/receipts`, `/uploads`, and `/vendor-lib`.

### Step 5: Directory Permissions
Ensure `logs/`, `receipts/`, and `uploads/admissions/` are writable by the web server (`755` permissions).

### Option B: Cloud / Docker Container Deployment
The repository includes production-ready [`Dockerfile`](../Dockerfile) and [`docker-compose.yml`](../docker-compose.yml) manifests:
```bash
docker compose up -d --build
```
- The `db` service starts **MySQL 8.0** and auto-imports `database/database.sql` on first boot.
- The `web` service runs **PHP 8.3 Apache** with `pdo_mysql`, `mod_rewrite`, and `mod_headers` enabled on port `8080`.
- For managed cloud PaaS platforms (**Render Web Service**, **Railway**, **Fly.io**), point the build at `Dockerfile` and set environment variables (`APP_ENV=production`, `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).

---

## 3. Post-Deployment Smoke Test Checklist
- [ ] Visit `https://yourdomain.com/health.php` -> returns HTTP `200` with `"status": "ok"` and `"tables_present": 30`.
- [ ] Visit `https://yourdomain.com/` -> redirects cleanly to `login.php`.
- [ ] Visit `https://yourdomain.com/.env` and `https://yourdomain.com/config/db.php` -> returns `403 Forbidden`.
- [ ] Register a test student account -> verify redirect to dashboard and welcome notification.
- [ ] Submit an admission application -> verify `APP-YYYY-00001` summary appears.
- [ ] Sign in to `admin/login.php` -> approve test admission, confirm Register No. is generated, and verify Admin attendance view is read-only.
- [ ] Sign in to `teacher/login.php` -> mark class P/A attendance, grade assignments, enter subject marks, and download salary payslip PDF.
- [ ] Sign in to `management/login.php` -> review revenue analytics, process teacher payroll, approve scholarships, record campus expenses, and view read-only attendance oversight.
- [ ] Sign back in as student -> verify scholarship deduction, pay partial fee -> click **Download PDF** on receipt and verify PDF opens cleanly.
- [ ] Run automated verification suite (`php tests/run_tests.php https://yourdomain.com`) and inspect `/logs/app.log` to confirm zero PHP warnings or PDO errors.
