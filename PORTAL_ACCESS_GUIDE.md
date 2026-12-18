# College Portal — URLs & Login Credentials

**Local Server Base URL (Running Now):** `http://127.0.0.1:8000`  
*(If deployed under XAMPP `htdocs/college-portal`, replace `http://127.0.0.1:8000` with `http://localhost/college-portal`.)*

---

## 1. Login Credentials (All 4 Portals)

All seeded accounts use the password **`password`**.

### Admin Head
| Role | Name | Email | Password | Login URL |
|---|---|---|---|---|
| **Admin Head** | Dr. Meera Kulkarni | `admin@vanguardcollege.edu` | `password` | http://127.0.0.1:8000/admin/login.php |

### Management
| Role | Name | Email | Password | Login URL |
|---|---|---|---|---|
| **Management** | Mr. Vikramaditya Sen | `management@vanguardcollege.edu` | `password` | http://127.0.0.1:8000/management/login.php |

### Teachers (Faculty)
| Role | Name | Email | Password | Assigned Subjects | Login URL |
|---|---|---|---|---|---|
| **Teacher (CSE)** | Prof. Arvind Rao | `arvind.rao@vanguardcollege.edu` | `password` | `CS101`, `CS102` | http://127.0.0.1:8000/teacher/login.php |
| **Teacher (Math/CSE)** | Dr. Kavitha Iyer | `kavitha.iyer@vanguardcollege.edu` | `password` | `MA101`, `CS103` | http://127.0.0.1:8000/teacher/login.php |

### Students
| Student | Email | Password | Register No. | Seeded State | Login URL |
|---|---|---|---|---|---|
| **Aarav Sharma** | `aarav.sharma@student.edu` | `password` | `VIT2026CSE001` | Admission Approved, payments, leaves, attendance, results, assignments, library | http://127.0.0.1:8000/login.php |
| **Priya Nair** | `priya.nair@student.edu` | `password` | Pending | Admission Under Review (`APP-2026-00002`, B.Tech ECE) | http://127.0.0.1:8000/login.php |
| **Rohan Verma** | `rohan.verma@student.edu` | `password` | Pending | Registered, admission not applied yet | http://127.0.0.1:8000/login.php |

### Local MySQL Database Credentials (from `.env`)
- **Host:** `127.0.0.1`
- **Port:** `3306`
- **Database:** `college_portal`
- **Username:** `root`
- **Password:** *(empty)*

---

## 2. All Portal URLs

### Public & Authentication Pages
- **Home / Auto-Redirect:** http://127.0.0.1:8000/index.php
- **Student Login:** http://127.0.0.1:8000/login.php
- **Student Registration:** http://127.0.0.1:8000/register.php
- **Teacher Login:** http://127.0.0.1:8000/teacher/login.php
- **Management Login:** http://127.0.0.1:8000/management/login.php
- **Admin Head Login:** http://127.0.0.1:8000/admin/login.php
- **Public Credential & Receipt Verifier:** http://127.0.0.1:8000/verify.php
- **Deployment Health Check JSON:** http://127.0.0.1:8000/health.php
- **Logout:** http://127.0.0.1:8000/logout.php
- **UI Component Style Guide:** http://127.0.0.1:8000/styleguide.php

### Student Portal *(requires Student login)*
- **Dashboard:** http://127.0.0.1:8000/student/dashboard.php
- **Attendance & Class Timetable:** http://127.0.0.1:8000/student/academics.php
- **Course Assignments:** http://127.0.0.1:8000/student/assignments.php
- **Academic Calendar of Events:** http://127.0.0.1:8000/student/calendar.php
- **Exam Results & SGPA Grade Card:** http://127.0.0.1:8000/student/results.php
- **Campus Library & OPAC Catalog:** http://127.0.0.1:8000/student/library.php
- **Admission Application Form:** http://127.0.0.1:8000/student/admission.php
- **Fee Payment:** http://127.0.0.1:8000/student/fees.php
- **Fee Receipt (HTML):** http://127.0.0.1:8000/student/receipt.php?id=1
- **Fee Receipt (PDF):** http://127.0.0.1:8000/student/receipt.php?id=1&format=pdf
- **Leave Application:** http://127.0.0.1:8000/student/leave.php
- **Digital Smart Student ID Card:** http://127.0.0.1:8000/student/id_card.php
- **Official Bonafide Certificate (PDF):** http://127.0.0.1:8000/student/bonafide_pdf.php
- **Campus Notice Board:** http://127.0.0.1:8000/student/notices.php
- **Student Helpdesk & Certificate Desk:** http://127.0.0.1:8000/student/helpdesk.php
- **My Profile:** http://127.0.0.1:8000/student/profile.php
- **Application Status:** http://127.0.0.1:8000/student/status.php
- **Change Password:** http://127.0.0.1:8000/student/change_password.php

### Teacher Portal *(requires Teacher login)*
- **Faculty Dashboard:** http://127.0.0.1:8000/teacher/dashboard.php
- **Class Attendance Register (P/A):** http://127.0.0.1:8000/teacher/attendance.php
- **Assignments & Evaluation:** http://127.0.0.1:8000/teacher/assignments.php
- **Subject Marks & Grading:** http://127.0.0.1:8000/teacher/results.php
- **Teaching Schedule & Calendar:** http://127.0.0.1:8000/teacher/timetable.php
- **My Students & Progress Roster:** http://127.0.0.1:8000/teacher/students.php
- **Student Leave Roster:** http://127.0.0.1:8000/teacher/leaves.php
- **Salary & Payslips:** http://127.0.0.1:8000/teacher/payouts.php
- **Payslip PDF Download:** http://127.0.0.1:8000/teacher/payslip_pdf.php?id=1
- **Campus Notice Board:** http://127.0.0.1:8000/teacher/notices.php
- **Change Password (All Roles):** http://127.0.0.1:8000/change_password.php

### Management Portal *(requires Management login)*
- **Executive Overview:** http://127.0.0.1:8000/management/dashboard.php
- **Financial Analytics:** http://127.0.0.1:8000/management/finance.php
- **Teacher & Staff Payroll:** http://127.0.0.1:8000/management/payroll.php
- **Scholarships & Fee Waivers:** http://127.0.0.1:8000/management/scholarships.php
- **Campus Expenses & Budgets:** http://127.0.0.1:8000/management/expenses.php
- **Fee & Intake Policy:** http://127.0.0.1:8000/management/courses.php
- **Intake & Seat Capacity:** http://127.0.0.1:8000/management/admissions.php
- **Student Attendance Oversight (Read-Only):** http://127.0.0.1:8000/management/attendance.php
- **Executive Circulars:** http://127.0.0.1:8000/management/notices.php
- **Governance Audit:** http://127.0.0.1:8000/management/audit.php

### Admin Head Portal *(requires Admin Head login)*
- **Admin Head Overview:** http://127.0.0.1:8000/admin/dashboard.php
- **Manage Admissions:** http://127.0.0.1:8000/admin/admissions.php
- **Manage Leave Requests:** http://127.0.0.1:8000/admin/leaves.php
- **Fee Payments Ledger:** http://127.0.0.1:8000/admin/payments.php
- **Courses & Fee Structures:** http://127.0.0.1:8000/admin/courses.php
- **Student Directory:** http://127.0.0.1:8000/admin/students.php
- **Staff & Role Management:** http://127.0.0.1:8000/admin/staff.php
- **Academics (Read-Only Attendance & Timetable):** http://127.0.0.1:8000/admin/academics.php
- **Academic Calendar Manager:** http://127.0.0.1:8000/admin/calendar.php
- **Exam Results & GPA Manager:** http://127.0.0.1:8000/admin/results.php
- **Campus Library Manager:** http://127.0.0.1:8000/admin/library.php
- **Campus Notice Board Manager:** http://127.0.0.1:8000/admin/notices.php
- **Student Helpdesk Queue:** http://127.0.0.1:8000/admin/helpdesk.php
- **Admin Audit Logs:** http://127.0.0.1:8000/admin/audit_logs.php

---

## 3. Automated Test Command
```powershell
& "$env:LOCALAPPDATA\Programs\php\php.exe" "c:\Users\Pavithra K\Downloads\int\tests\run_tests.php" "http://127.0.0.1:8000"
```
