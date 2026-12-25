# DaryeelCare Clinic Management System

A web system for a small clinic. Patients book appointments online, the clinic approves them, doctors record visits and lab tests, and every record is kept safe in one MySQL database.

Built with plain **PHP (PDO) + MySQL** and runs on **XAMPP**.

---

## Main features

**Three kinds of users, one login page** (phone number + password). Each role only sees its own pages.

| Admin | Doctor | Patient |
|---|---|---|
| Dashboard with clinic totals, today's numbers and recent activity | Dashboard with today's patients, requests and waiting lab tests | Dashboard with the next appointment |
| Departments: add, edit, deactivate, delete | Today's appointments in time order | Register an account |
| Doctors: add, view, edit, deactivate, delete, assign department | Approve / reject appointment requests | Book an appointment (only free times are shown) |
| Doctor schedules: working days, hours, slot length | Record a visit (diagnosis, prescription, notes) | See appointment status, cancel |
| Patients: register, search, view full record, edit, block | Mark a no-show | Visit history with prescriptions |
| Appointments: book, approve, reject, cancel, change doctor or time | Order lab tests and record results (with PDF/JPG/PNG file) | Lab results |
| All visits, with filters | My patients and their history | Edit profile, change password |
| Laboratory: record pending results | Manage own working days | |

**Appointment rules**

- A patient's booking is **pending** until the admin or the doctor **approves** it.
- Only times inside the doctor's schedule are offered, and a time that is taken disappears.
- The database itself also stops double booking (a `UNIQUE` key on doctor + date + time).
- A patient cannot have two appointments at the same moment.
- Cancelled or rejected appointments free the time again.

**Delete rules** (the foreign keys protect the medical records)

- A department can be deleted when it has no doctors.
- A doctor or patient can be deleted when he or she has no appointments. Otherwise deactivate or block the account.
- An appointment can be deleted after it was cancelled or rejected.
- A lab test can be deleted while it is still waiting for a result.

**Security**

- Passwords saved with `password_hash()` (bcrypt), never in plain text
- Prepared statements everywhere (no SQL injection)
- All output escaped with `htmlspecialchars()` (no XSS)
- A CSRF token in every form; data only changes by POST
- Role check at the top of every private page
- Session ends after 30 minutes without activity
- Uploaded lab files are checked by their real type, saved with random names, and only shown to the admin, the doctor of the visit, or the patient

---

## Technologies

HTML5 · CSS3 · JavaScript · PHP 8 (PDO) · MySQL / MariaDB · XAMPP · phpMyAdmin · Git · GitHub

---

## Folder structure

```
daryeelcare_clinic/
├── assets/
│   ├── css/style.css          the look of every page
│   ├── js/app.js              confirm boxes and quick table search
│   └── images/
├── database/
│   └── daryeelcare_clinic.sql  tables + fictional sample data
├── includes/
│   ├── config.example.php     settings template (copied to config.php)
│   ├── db.php                 one PDO connection
│   ├── auth.php               session, login and role checks
│   ├── functions.php          helpers (escape, CSRF, free time slots, uploads)
│   ├── header.php             top bar + menu of each role
│   └── footer.php
├── pages/
│   ├── login.php  register.php  logout.php  lab-file.php
│   ├── admin/     dashboard + appointments, patients, doctors,
│   │              departments, schedules, visits, lab
│   ├── doctor/    dashboard, today, appointments, visit, lab tests,
│   │              patients, history, schedule
│   └── patient/   dashboard, book, my-appointments, cancel,
│                  history, labs, profile
├── uploads/                   lab files (not uploaded to GitHub)
├── index.php                  public home page
└── README.md
```

## Database

8 tables, all InnoDB with foreign keys:

| Table | What it keeps |
|---|---|
| `users` | everyone who logs in (admin, doctor, patient) |
| `departments` | clinic sections |
| `doctors` | doctor details → `users`, `departments` |
| `doctor_schedules` | working days and hours → `doctors` |
| `patients` | patient details → `users` |
| `appointments` | bookings and their status → `patients`, `doctors` |
| `visits` | diagnosis and prescription of one appointment → `appointments` |
| `lab_results` | tests and results of one visit → `visits` |

---

## Installation (XAMPP on Windows)

### Automatic
Run `Setup-DaryeelCare.ps1` (it comes with the project). It copies the files to `C:\xampp\htdocs\daryeelcare_clinic`, starts Apache and MySQL, creates the database and opens the site.

### By hand
1. Copy the `daryeelcare_clinic` folder into `C:\xampp\htdocs\`.
2. In `includes/`, copy `config.example.php` and rename the copy to `config.php`.
   Change the values only if your MySQL user or password is different (XAMPP default: `root`, empty password).
3. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
4. Open **phpMyAdmin**: <http://localhost/phpmyadmin>
   1. Click **New** in the left panel, type `daryeelcare_clinic`, choose `utf8mb4_unicode_ci`, click **Create**.
   2. Select the `daryeelcare_clinic` database on the left.
   3. Click the **Import** tab → **Choose File** → `database/daryeelcare_clinic.sql` → **Import** (or **Go**).
   4. Check that the left panel now shows 8 tables: `appointments`, `departments`, `doctor_schedules`, `doctors`, `lab_results`, `patients`, `users`, `visits`.
5. Open <http://localhost/daryeelcare_clinic> and log in with a test account below.

MySQL is the database server (started in XAMPP); phpMyAdmin is only the web page used to look at and manage it.
If your MySQL `root` user has a password or MySQL runs on another port, put them in `DB_PASS` / `DB_PORT` in `includes/config.php`.

## Test accounts

All test accounts use the password **`Daryeel@2026`**. They are fictional demo users from the sample data. Change or remove them before real use.

| Role | Name | Phone (login) |
|---|---|---|
| Admin | Clinic Administrator | 0610000001 |
| Doctor | Dr. Ahmed Nur (General Medicine) | 0610000002 |
| Doctor | Dr. Sahra Omar (Paediatrics) | 0610000003 |
| Patient | Faadumo Hassan | 0610000006 |
| Patient | Mahad Abdi | 0610000007 |

Appointment dates in the sample data are calculated from the day you import the database, so the doctor's "Today" page always has patients to show.

## A quick demo

1. Log in as the **patient** `0610000007` → Book appointment → choose a time → it shows **Pending**.
2. Log out, log in as the **admin** `0610000001` → Appointments → **Approve** it.
3. Log in as **Dr. Ahmed** `0610000002` → Today → **Record visit** → order a lab test.
4. Log in as the **admin** → Laboratory → **Record result**.
5. Log in as the patient again → Visit history / Lab results.

---

## Screenshots

| Home | Admin dashboard |
|---|---|
| ![Home](docs/screenshots/home.png) | ![Admin dashboard](docs/screenshots/admin-dashboard.png) |

| Booking a time | Doctor: today |
|---|---|
| ![Booking](docs/screenshots/patient-booking.png) | ![Doctor today](docs/screenshots/doctor-today.png) |

---

## GitHub

Repository: https://github.com/zuhayrasuleiman-debug/daryeelcare-clinic-management-system

The real `includes/config.php` and uploaded patient files are listed in `.gitignore`, so they are never uploaded.
