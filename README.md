# AssignTrack — Student Assignment & Deadline Tracker

AssignTrack is a web-based assignment and deadline management application built for the **SWE-322: Web Programming Practice Lab** course. It helps students organize courses, categories, and assignments, monitor deadlines, update task statuses asynchronously, export filtered records to CSV, and view progress charts, while providing role-based access and administrative oversight.

## Key Features

### Core Features
- **Authentication & Session Management:** User registration (`signup.php`, `api/register.php`), login (`login.php`, `api/login.php`), logout (`logout.php`), and role-based session handling (`student` and `admin`).
- **Profile Management:** View and update student profile details (`student/profile.php`).
- **Assignment CRUD:** Create, view, edit, and delete assignments (`student/add_assignment.php`, `student/assignments.php`, `student/assignment.php`, `student/edit_assignment.php`, `student/delete_assignment.php`, and `api/assignments.php`).
- **Course & Category Organization:** Manage academic courses and assignment categories (`student/courses.php`, `student/categories.php`).
- **Deadlines, Priority & Status Tracking:** Track due dates, priority levels, and statuses (`Pending`, `In Progress`, `Completed`) with deadline helper labels (`Due today`, `Due in X days`, `Overdue by X days`).
- **Search, Filtering, Sorting & Pagination:** Filter and browse assignments cleanly on the dashboard and assignment views.
- **Asynchronous Updates (Fetch API):** Update assignment statuses smoothly without full page reloads (`api/status.php`).

### Advanced Features
- **Interactive Dashboard Charts:** Visualize assignment progress and breakdown using Chart.js on the student dashboard (`student/dashboard.php`).
- **CSV Export:** Export filtered assignment records as a `.csv` file (`api/export.php`).
- **Admin Panel:** Role-protected admin dashboard and user management (`admin/dashboard.php`, `admin/users.php`).
- **Activity Logging:** Audit user actions such as assignment creation, updates, status changes, and deletions in `activity_logs` via `ActivityLog`.

## Security Measures
- Password hashing and verification using `password_hash()` and `password_verify()`.
- Prepared statements with **PDO** to prevent SQL injection.
- **CSRF** token generation and validation (`includes/csrf.php`) on state-changing requests.
- Output escaping with `htmlspecialchars()` to mitigate XSS.
- Role-based access control and ownership checks so users only manage permitted resources.

## Tech Stack & Architecture
- **Architecture:** Object-Oriented PHP (OOP) backend with modular API endpoints, session/CSRF guards, and a relational MySQL database.
- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript, Fetch API, and Chart.js.
- **Backend:** PHP 8+ (OOP classes under `classes/`, helpers under `includes/`, JSON/CSV endpoints under `api/`).
- **Database:** MySQL (accessed via PDO) with 5 relational tables: `users`, `courses`, `categories`, `assignments`, and `activity_logs`.
- **Local Environment & Tools:** XAMPP (Apache & MySQL), Visual Studio Code, and Git.

## Project Structure

```text
Assigntrack/
├── admin/
│   ├── dashboard.php
│   └── users.php
├── api/
│   ├── assignments.php
│   ├── export.php
│   ├── login.php
│   ├── register.php
│   └── status.php
├── assets/
│   └── css/
│       └── dashboard.css
├── classes/
│   ├── ActivityLog.php
│   ├── Assignment.php
│   ├── Category.php
│   ├── Course.php
│   ├── Database.php
│   └── User.php
├── config/
│   ├── config.php
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   └── functions.php
├── sql/
│   └── schema.sql
├── student/
│   ├── add_assignment.php
│   ├── assignment.php
│   ├── assignments.php
│   ├── categories.php
│   ├── courses.php
│   ├── dashboard.php
│   ├── delete_assignment.php
│   ├── edit_assignment.php
│   └── profile.php
├── 404.php
├── AI_LOG.md
├── index.php
├── login.php
├── logout.php
└── signup.php