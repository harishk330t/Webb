# Project Report: Integrated College Management & Student Services Portal

---

## 1. Abstract
The **Integrated College Management & Student Services Portal** is a full-stack, database-driven web application designed to digitize core student and administrative workflows within a single unified platform. Built using Core PHP 8+ (PDO), MySQL 8, HTML5, CSS3, JavaScript, jQuery + AJAX, and Bootstrap 5, the portal enables students to register, submit multi-step admission applications, complete simulated fee payments with instant PDF receipts, apply for leave with date-overlap validation, manage contact profiles, and track every request status in real time. A dedicated administrative panel empowers staff to review admissions, auto-assign official register numbers upon approval, decide leave requests, audit fee transactions, and configure course fee structures.

---

## 2. Problem Statement
In many educational institutions, student admissions, fee collection, and leave approvals are handled through disconnected spreadsheets, paper forms, and separate portals. Students lack a unified view of their application progress, pending fee balances, and leave approvals, while administrators face manual data entry errors, duplicate applications, overlapping leave approvals, and delayed receipt generation.

---

## 3. Objectives
- Provide a responsive, accessible single portal for all student services across desktop, tablet, and mobile viewports.
- Enforce strict relational data integrity in MySQL using primary keys, foreign keys, unique constraints, and transactions.
- Prevent common web vulnerabilities (SQL injection, XSS, CSRF, IDOR, and concurrent double-payments).
- Offer asynchronous AJAX workflows with instant client-side UX feedback paired with authoritative server-side re-validation.
- Deliver downloadable PDF fee receipts compatible with zero-dependency shared PHP hosting.

---

## 4. Scope
- **Student Portal (`/student/*`)**: Registration, Login, Dashboard, 4-Step Admission Wizard (with Marksheet PDF upload), Fee Payment & PDF Receipts, Leave Application & Cancellation, Subject Attendance (with clickable dated P/A log modal) & Weekly Timetable, Assignments, Academic Calendar of Events, Exam Results & SGPA Grade Card, Library OPAC, Digital ID Card & Bonafide PDF, Profile Management, Tabbed Application Status Tracker, Notice Board, Helpdesk, Notification Bell.
- **Teacher Portal (`/teacher/*`)**: Faculty Login, Dashboard, Exclusive Attendance Marking (dated class `P`/`A` roster + subject totals adjustment), Assignments Creation & Grading, Subject Marks & Grade Entry, Teaching Schedule, Enrolled Student Progress Roster, Student Leave Review, Salary Payouts & PDF Payslips, Notice Board.
- **Management Portal (`/management/*`)**: Executive Login, Executive Overview (Revenue, Net Balance, Payroll, Expenses, Scholarships), Financial Analytics & Pending Receivable Reminders, Teacher & Staff Payroll Processing, Student Scholarships & Fee Waivers, Campus Expenses & Department Budgets, Course Fee & Intake Policy, Intake Analytics, Read-Only Student Attendance Oversight, Executive Circulars, Governance Audit.
- **Admin Head Portal (`/admin/*`)**: Admin Login, Overview Dashboard, Admission Review & Register Number Generation, Leave Approval/Rejection, Fee Payments Ledger, Courses & Fee Structures, Student Directory, Staff & Subject Allocation, Read-Only Attendance Oversight & Timetable Manager, Academic Calendar Manager, Results Manager, Library Catalog Manager, Notice Board, Helpdesk Queue, Audit Logs.

---

## 5. Existing vs. Proposed System

| Aspect | Existing Manual / Fragmented System | Proposed Integrated Portal |
|---|---|---|
| **Admissions** | Paper forms or static Google Forms; manual numbering | 4-step validated wizard generating unique `APP-YYYY-NNNNN` & DB summary |
| **Fee Tracking** | Manual ledgers; delayed paper receipts | Live DB balance calculation, row-locked transactions, instant PDF receipts |
| **Leave Requests** | Written letters; no overlap checking | Digital form with live day counter & automatic overlap detection |
| **Status Tracking** | Repeated office visits for updates | Unified searchable, filterable, sortable status hub + bell notifications |
| **Data Security** | Shared spreadsheets with weak access control | Role-based sessions, CSRF tokens, bcrypt passwords, PDO prepared statements |

---

## 6. Hardware & Software Requirements
- **Server / Local Runtime**: XAMPP (Apache 2.4+, PHP 8.1+, MySQL 8.0 / MariaDB 10.4+), 2 GB RAM minimum.
- **Client Browser**: Modern Chrome, Edge, Firefox, or Safari (desktop & mobile 360px+).
- **Technologies**: HTML5, CSS3 (Custom Properties), JavaScript (ES6), jQuery 3.7.1, Bootstrap 5.3.3, Core PHP 8+ PDO, Pure-PHP PDF 1.4 Writer (`SimplePdfWriter`).

---

## 7. System Architecture & Data Flow Diagram (DFD)

### Architecture Overview
Three-tier web architecture:
1. **Presentation Tier**: Semantic HTML5 + CSS Design System (`tokens.css`, `components.css`), Bootstrap 5 grid/modals, jQuery AJAX (`ui.js`, `validators.js`).
2. **Application & API Tier**: PHP 8+ pages (`/student/*`, `/admin/*`) and JSON endpoints (`/api/*`) protected by `auth.php` and `csrf.php`.
3. **Data Tier**: Normalized MySQL InnoDB database (`college_portal`) accessed exclusively via PDO prepared statements (`config/db.php`).

### Level-0 & Level-1 DFD (ASCII)
```text
[Student]    --(Forms/Service APIs)--> (1.0 Auth Guard) <---> [users / students / student_profiles]
[Teacher]    --(Attendance/Marks)----> (2.0 Faculty APIs) <-> [student_attendance / assignments / student_results]
[Management] --(Payroll/Waivers)-----> (3.0 Finance APIs) <-> [staff_payroll / student_scholarships / campus_expenses]
[Admin Head] --(Admissions/Ops)------> (4.0 Admin APIs)   <-> [admissions / leave_applications / course_timetable]
                                                  |
                                                  v
                                        [notifications & admin_audit_logs] ---> (Bell Alerts & Audit)
```

---

## 8. ER Diagram & Database Schema
The database consists of **30 normalized InnoDB tables**: `users`, `admin_users`, `departments`, `courses`, `fee_structures`, `students`, `student_profiles`, `admissions`, `fee_payments`, `leave_applications`, `notifications`, `admission_documents`, `admin_audit_logs`, `course_timetable`, `student_attendance`, `campus_notices`, `support_tickets`, `student_attendance_logs`, `academic_events`, `student_results`, `library_books`, `library_issues`, `teachers`, `management_users`, `teacher_subjects`, `assignments`, `assignment_submissions`, `staff_payroll`, `student_scholarships`, and `campus_expenses`.
- `users` 1:1 `students` / `teachers` / `management_users` / `admin_users`
- `students` 1:1 `admissions` (enforces 1 active application per student)
- `students` 1:N `fee_payments`, `leave_applications`, `student_scholarships`, `student_attendance_logs`, `student_results`
- `departments` 1:N `courses` 1:1 `fee_structures`; `departments` 1:N `campus_expenses`
- `users` (staff) 1:N `staff_payroll` (`UNIQUE (staff_user_id, pay_month)`)

*(Full DDL and seed script are located in `database/database.sql`.)*

---

## 9. Module Descriptions
1. **Design System & Layout (`layout/`, `assets/`, `styleguide.php`)**: Reusable CSS tokens, accessible modals/toasts, responsive sidebar/drawer/mobile bottom bar.
2. **Authentication & Security (`includes/auth.php`, `csrf.php`, `validators.php`)**: Bcrypt hashing, session regeneration, inactivity timeout, role isolation, CSRF token checks.
3. **Student Dashboard (`student/dashboard.php`)**: 4-step admission tracker, 6 KPI cards, fee settlement progress bar, recent payments and leaves.
4. **Admission Module (`student/admission.php`, `api/admission_submit.php`)**: Multi-step validated form preventing duplicate applications and persisting profile/admission records atomically.
5. **Fee Payment & PDF Receipt (`student/fees.php`, `student/receipt.php`, `api/payment_submit.php`)**: Live remaining-balance calculation, simulated payment confirmation modal, `SELECT ... FOR UPDATE` balance verification, pure-PHP PDF 1.4 download.
6. **Leave Module (`student/leave.php`, `api/leave_submit.php`, `api/leave_cancel.php`)**: Date range validation, overlap prevention against Pending/Approved leaves, live day & character counters.
7. **Profile Module (`student/profile.php`, `api/profile_update.php`)**: View/Edit toggle for contact fields; locked academic fields protected server-side against tampering.
8. **Application Status Hub (`student/status.php`, `api/status_list.php`)**: AJAX tabs with search, status filtering, whitelisted sorting, and 10-row pagination.
9. **Admin Panel (`admin/*.php`, `api/admin_*.php`)**: Admission approval with automatic Register Number assignment (`VIT2026CSE001`), leave approval/rejection, fee ledger, and course fee editor.

---

## 10. Implementation & Security Notes
- **Prepared Statements**: `PDO::ATTR_EMULATE_PREPARES => false` ensures true native MySQL parameterization across every query.
- **IDOR Prevention**: Every student API resolves `student_id` exclusively from `$_SESSION['student_id']`.
- **Race-Condition Safety**: Fee payments lock the student row via `SELECT ... FOR UPDATE` inside a transaction before computing remaining balance.
- **XSS Protection**: All PHP outputs pass through `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`), and JS dynamic DOM rendering uses `.text()` or `PortalUI.escapeHtml()`.

---

## 11. Testing & Deployment Summary
See `docs/TEST_CASES.md` for the functional, boundary, security, and role-isolation test matrix, `tests/run_tests.php` (`143+` automated HTTP/DB assertions), `health.php` for post-deployment verification, and `docs/DEPLOYMENT.md` for shared-hosting, cloud PaaS, and Docker deployment instructions.

---

## 12. Future Enhancements
- Automated email/SMS notifications via SMTP gateway
- Real payment gateway webhook integration (Razorpay / Stripe sandbox)
- Biometric / RFID hardware attendance ingestion API for faculty classrooms

---

## 13. Conclusion
The portal successfully unifies student admissions, fee payments, leave tracking, profile updates, and administrative approvals into a secure, maintainable Core PHP and MySQL application ready for both XAMPP demonstration and shared-hosting deployment.

---

## 14. 15 Viva Questions & Answers

1. **Q: Why did you choose PDO instead of `mysqli`?**
   **A:** PDO supports native prepared statements with named/positional parameters across multiple database drivers, cleaner exception handling (`PDO::ERRMODE_EXCEPTION`), and `ATTR_EMULATE_PREPARES => false` for strong SQL injection protection.

2. **Q: How do you prevent SQL injection on dynamic `ORDER BY` sorting in `status_list.php`?**
   **A:** Since column names cannot be bound as PDO parameters, we map the user's `sort` parameter against an explicit PHP whitelist array (`$sortMap`) and fall back to a safe default column.

3. **Q: How does your system prevent a student from paying more than their pending fee via concurrent tabs or tampered requests?**
   **A:** `api/payment_submit.php` disables the submit button in the UI and, on the server, starts a database transaction, acquires a row lock (`SELECT ... FOR UPDATE`) on the `students` row, recalculates `pending_fee` from `fee_structures` minus `Successful` payments, and rejects any amount exceeding `pending_fee`.

4. **Q: How do you protect against Cross-Site Request Forgery (CSRF)?**
   **A:** Every session generates a cryptographically random 64-hex CSRF token (`bin2hex(random_bytes(32))`). All state-changing POST forms and `$.ajax` requests submit this token (via hidden input or `X-CSRF-Token` header), verified server-side with `hash_equals()`.

5. **Q: How do you prevent Cross-Site Scripting (XSS)?**
   **A:** All server-rendered HTML outputs are escaped using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` via `e()`, and client-side jQuery templates escape dynamic values using `.text()` or `PortalUI.escapeHtml()`.

6. **Q: What is IDOR, and how does this portal stop it?**
   **A:** Insecure Direct Object Reference occurs when a user changes an ID parameter (e.g., `?id=5`) to access another user's record. Here, student APIs never accept `student_id` from requests—they always use `$_SESSION['student_id']`, and `receipt.php` filters `WHERE fp.id = ? AND fp.student_id = ?`.

7. **Q: Why is `register_no` nullable in the `students` table?**
   **A:** Per business rules, a student receives an official Register Number (e.g., `VIT2026CSE001`) only after an administrator reviews and approves their admission application.

8. **Q: How does leave overlap detection work in SQL?**
   **A:** Two date ranges `[S1, E1]` and `[S2, E2]` overlap if and only if `S1 <= E2 AND E1 >= S2`. We query `leave_applications` for the same student where `status IN ('Pending', 'Approved')` matching this condition inside a locked transaction.

9. **Q: Why did you bundle a pure-PHP PDF writer instead of Composer libraries like Dompdf?**
   **A:** Shared hosting plans often lack CLI/Composer access and differ in PHP extensions (`gd`/`mbstring`). A lightweight zero-dependency PDF 1.4 writer in `/vendor-lib/fpdf/fpdf.php` guarantees downloadable PDF receipts everywhere, backed by a print-ready HTML fallback.

10. **Q: How are passwords stored and verified?**
    **A:** Passwords are hashed with `password_hash($pw, PASSWORD_DEFAULT)` (bcrypt with automatic random salt) and checked with `password_verify()`. Plaintext passwords are never stored or logged.

11. **Q: Why do you call `session_regenerate_id(true)` on login?**
    **A:** It replaces the pre-login session ID with a fresh ID and deletes the old session file, preventing session fixation attacks.

12. **Q: How are `DECIMAL(10,2)` columns better than `FLOAT` for fees?**
    **A:** `FLOAT` uses binary floating-point representation which introduces rounding inaccuracies (e.g., `0.1 + 0.2 != 0.3`), whereas `DECIMAL(10,2)` stores exact base-10 monetary values.

13. **Q: What happens if a simulated payment is marked `Pending` or `Failed`?**
    **A:** The transaction is logged in `fee_payments` for audit/demo visibility, but `get_student_fee_summary()` sums only `payment_status = 'Successful'` rows, so `Pending` or `Failed` payments never reduce the pending fee balance.

14. **Q: How does the portal prevent students from editing locked profile fields like `register_no` or `admission_status`?**
    **A:** In the UI they are rendered `readonly` with a lock icon, and on the server `api/profile_update.php` both ignores non-contact columns in its `UPDATE` statement and explicitly rejects requests containing forbidden field keys (`403`).

15. **Q: How does the frontend remain responsive across 360px, 768px, and 1280px?**
    **A:** CSS media queries switch the fixed 260px desktop sidebar to a 76px icon rail on tablets (`768–991px`) and an off-canvas drawer plus 4-item bottom tab bar on mobile (`<768px`), while `.portal-table-responsive` transforms table rows into stacked key-value cards on mobile.
