# Integrated College Management & Student Services Portal

A database-driven web portal built with **Core PHP 8+ (PDO)**, **MySQL 8 / MariaDB**, **HTML5**, **CSS3**, **JavaScript**, **jQuery + AJAX**, and **Bootstrap 5** (grid, utilities, off-canvas/modals).

---

## Local Setup on XAMPP

1. **Copy Project Folder**
   - Place the portal files inside your XAMPP web root, e.g. `C:\xampp\htdocs\college-portal\` (Windows) or `/Applications/XAMPP/htdocs/college-portal/` (macOS).
2. **Start Services**
   - Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. **Create & Import Database**
   - Open `http://localhost/phpmyadmin`.
   - Click **Import**, choose `database/database.sql`, and click **Go**.
   - This creates `college_portal`, all **30 normalized tables**, indexes, foreign keys, sample courses/fees, and demo accounts (across Student, Teacher, Management, and Admin Head roles).
4. **Configure Environment**
   - Copy `.env.example` to `.env`:
     - Set `DB_HOST=127.0.0.1`, `DB_NAME=college_portal`, `DB_USER=root`, `DB_PASS=` (empty on default XAMPP).
     - Set `APP_URL=http://localhost/college-portal`.
5. **Open in Browser**
   - **Student Portal:** `http://localhost/college-portal/login.php`
   - **Teacher Portal:** `http://localhost/college-portal/teacher/login.php`
   - **Management Portal:** `http://localhost/college-portal/management/login.php`
   - **Admin Head Portal:** `http://localhost/college-portal/admin/login.php`
   - **Health Check:** `http://localhost/college-portal/health.php`
   - **UI Component Style Guide:** `http://localhost/college-portal/styleguide.php`

   *(See `PORTAL_ACCESS_GUIDE.md` for all demo logins and `docs/DEPLOYMENT.md` for Docker / Cloud deployment instructions.)*

---

## Default Demo Credentials (Seed Data)

> Change all passwords before deploying to a live server.

| Role | Email | Password | Seeded State |
|---|---|---|---|
| **Admin** | `admin@vanguardcollege.edu` | `password` | Full admin panel access |
| **Student 1** | `aarav.sharma@student.edu` | `password` | Admission Approved (`VIT2026CSE001`), 2 fee payments, 2 leaves |
| **Student 2** | `priya.nair@student.edu` | `password` | Admission Under Review (`APP-2026-00002`), no payments yet |
| **Student 3** | `rohan.verma@student.edu` | `password` | Registered, admission not applied yet |

---

## Folder Map

- `config/` — `.env` loader (`config.php`) and singleton PDO connector (`db.php`)
- `includes/` — Session & role guards (`auth.php`), CSRF (`csrf.php`), validators (`validators.php`), formatting (`helpers.php`), shared queries (`student_queries.php`)
- `layout/` — Reusable `header.php`, `sidebar.php`, `footer.php`
- `student/` — `dashboard.php`, `admission.php`, `fees.php`, `receipt.php`, `leave.php`, `profile.php`, `status.php`, `change_password.php`
- `admin/` — `login.php`, `dashboard.php`, `admissions.php`, `leaves.php`, `payments.php`, `courses.php`
- `api/` — JSON endpoints with PDO prepared statements, CSRF validation, and transaction locking
- `assets/` — `css/tokens.css`, `css/components.css`, `css/print.css`, `js/ui.js`, `js/validators.js`, `img/logo.svg`
- `vendor-lib/fpdf/` — Lightweight zero-dependency pure-PHP PDF 1.4 receipt writer
- `database/` — `database.sql` schema & seed script
- `docs/` — `TEST_CASES.md`, `DEPLOYMENT.md`, `PROJECT_REPORT.md`

---

## Screenshots Checklist (For Project Report)

1. `01_login_desktop.png` — Split-panel Student Login (`1280px`)
2. `02_styleguide.png` — Design System Style Guide (`styleguide.php`)
3. `03_student_dashboard.png` — Student Dashboard with 4-step tracker & KPI cards
4. `04_admission_wizard.png` — 4-Step Admission Form & Submitted Summary
5. `05_fee_payment_modal.png` — Fee Payment with live remaining balance & confirmation modal
6. `06_pdf_receipt.png` — Generated Fee Receipt (HTML Print & PDF download)
7. `07_leave_application.png` — Leave Form with live day counter & history table
8. `08_profile_edit.png` — Profile View/Edit toggle & locked administration fields
9. `09_status_tabs.png` — Application Status tabs (`Admission | Payments | Leaves`)
10. `10_admin_panel.png` — Admin Admissions & Leaves approval workflow
11. `11_mobile_360px.png` — Mobile responsive drawer, bottom bar & stacked table cards (`360px`)
=======
# Webb