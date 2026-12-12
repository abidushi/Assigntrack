# Final Project Report: AssignTrack

**Course:** SWE-322: Web Programming Practice Lab  
**Project Title:** AssignTrack — Student Assignment & Deadline Management System  
**Submitted By:** Avishikta Goswami Bidushi (`abidushi`)  
**Date:** December 12, 2026  

---

## 1. Executive Summary & Project Overview
**AssignTrack** is a web-based assignment and deadline management system developed for the **SWE-322: Web Programming Practice Lab** course. Students frequently juggle multiple courses, assignment categories, priority levels, and shifting deadlines across separate notes or spreadsheets. AssignTrack centralizes academic task tracking into a single role-aware web application where students can manage courses, categories, and assignments, monitor due dates, update statuses asynchronously via the Fetch API, inspect visual progress charts, and export filtered assignment data to CSV, while administrators can oversee users and system activity.

### Key Objectives
- Provide a structured, user-friendly platform for tracking academic assignments, deadlines, priorities, and completion statuses.
- Implement a clean Object-Oriented PHP (OOP) backend backed by relational MySQL tables via PDO.
- Enforce authentication, session protection, CSRF defense, output escaping, and role-based access control (`student` and `admin`).
- Support asynchronous status updates, visual dashboard summaries, CSV export, and audit logging.

---

## 2. System Architecture & Tech Stack
AssignTrack follows a modular client-server architecture built with object-oriented PHP on the server side, MySQL for relational persistence, and Bootstrap 5 with JavaScript (`Fetch API` and `Chart.js`) on the client side.

### Technology Stack
- **Architecture:** OOP PHP backend, session/CSRF guards, modular PHP endpoints (`api/`), role-based page views (`student/`, `admin/`), and relational MySQL database (`assigntrack`).
- **Frontend:** HTML5, CSS3 (`assets/css/dashboard.css`), Bootstrap 5, JavaScript, Fetch API, and Chart.js.
- **Backend:** PHP 8+ (OOP model classes in `classes/`, shared helpers in `includes/`, JSON/CSV endpoints in `api/`).
- **Database:** MySQL accessed via PHP Data Objects (**PDO**) with prepared statements.
- **Development & Version Control Tools:** XAMPP (Apache & MySQL), Visual Studio Code, and Git.

---

## 3. Database Design & ER Diagram
The `assigntrack` database consists of **5 relational tables**: `users`, `courses`, `categories`, `assignments`, and `activity_logs`.

### Tables & Relationships Summary
- **`users`:** Stores user accounts (`id`, `name`, `email`, `password`, `role`, `created_at`, `updated_at`), with `role` supporting `student` and `admin`.
- **`courses`:** Stores academic courses (`id`, `user_id`, `code`, `title`, `instructor`, `semester`, `created_at`), linked to `users.id` (`ON DELETE CASCADE`).
- **`categories`:** Stores assignment categories (`id`, `user_id`, `name`, `color`, `created_at`), linked to `users.id` (`ON DELETE CASCADE`).
- **`assignments`:** Stores tasks (`id`, `user_id`, `course_id`, `category_id`, `title`, `description`, `due_date`, `priority`, `status`, `created_at`, `updated_at`), linked to `users.id` (`ON DELETE CASCADE`), `courses.id` (`ON DELETE SET NULL`), and `categories.id` (`ON DELETE SET NULL`).
- **`activity_logs`:** Records audit events (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`, `created_at`), linked to `users.id` (`ON DELETE SET NULL`).

### ER Diagram
```mermaid
erDiagram
    USERS ||--o{ COURSES : "owns (1:N)"
    USERS ||--o{ CATEGORIES : "owns (1:N)"
    USERS ||--o{ ASSIGNMENTS : "owns (1:N)"
    USERS ||--o{ ACTIVITY_LOGS : "performs (1:N)"
    COURSES ||--o{ ASSIGNMENTS : "groups (1:N)"
    CATEGORIES ||--o{ ASSIGNMENTS : "classifies (1:N)"

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        varchar role
        timestamp created_at
        timestamp updated_at
    }

    COURSES {
        int id PK
        int user_id FK
        varchar code
        varchar title
        varchar instructor
        varchar semester
        timestamp created_at
    }

    CATEGORIES {
        int id PK
        int user_id FK
        varchar name
        varchar color
        timestamp created_at
    }

    ASSIGNMENTS {
        int id PK
        int user_id FK
        int course_id FK
        int category_id FK
        varchar title
        text description
        datetime due_date
        varchar priority
        varchar status
        timestamp created_at
        timestamp updated_at
    }

    ACTIVITY_LOGS {
        int id PK
        int user_id FK
        varchar action
        varchar entity_type
        int entity_id
        text details
        timestamp created_at
    }