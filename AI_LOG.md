# AI Usage Log — AssignTrack

Course: SWE-322 (Web Programming Practice Lab)  
Submitted by: Avishikta Goswami Bidushi (ID: 242-134-014)  
Submitted to: Lukman Nakib  
Proposal Date: 13/11/2026  

## Overview
AI assistance was used as a support tool during planning, boilerplate structuring, debugging, and documentation drafting for AssignTrack. All generated suggestions were reviewed, adapted to the project structure, syntax-checked with PHP CLI (`php -l`), and tested locally in XAMPP (`Apache` and `MySQL`).

## Development & Usage Log

| Stage / Area | How AI Was Used | Verification & Adaptation by Student |
| :--- | :--- | :--- |
| Project Structure & Setup | Outlined folder layout (`config/`, `classes/`, `includes/`, `api/`, `student/`, `admin/`, `assets/`, `sql/`) and XAMPP workflow. | Created folders and files in `D:\xampp\htdocs\Assigntrack` and verified directory structure in VS Code. |
| Database & OOP Backend | Assisted with PDO database connection patterns, authentication/CRUD endpoints, activity logging hooks, and `getDeadlineStatusLabel()` helper. | Adjusted to existing `assigntrack` database schema, verified with `D:\xampp\php\php.exe -l`, and tested in browser. |
| Frontend & Advanced Features | Helped structure Chart.js visualizations, CSV export (`api/export.php`), admin views, and deadline status badges. | Inspected output in browser and verified routes, filters, and role access. |
| Debugging & Syntax Checks | Helped diagnose syntax and flow issues during development. | Ran `php -l` checks on modified PHP files and resolved errors before moving forward. |
| Documentation | Helped draft `README.md`, `AI_LOG.md`, ER diagram notes, and submission report outlines. | Reviewed every section for accuracy against the submitted proposal and implemented codebase. |

## Key Principles Followed
- Core application logic, security checks (session handling, CSRF tokens, prepared statements, ownership checks), and database state were verified directly rather than accepted blindly.
- AI served as a productivity and learning aid while keeping full ownership and understanding of the codebase for lab evaluation.