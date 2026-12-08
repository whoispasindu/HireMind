HireMind — AI Projects & Services Freelancing Platform

PUSL2019 Information Management & Retrieval · Coursework C1 (group work)

HireMind connects clients and organisations with freelancers who offer AI projects and services:
Machine Learning, Deep Learning, NLP, Computer Vision, Generative AI and Data Analytics.
Clients post projects with required skills and requirements. Freelancers send proposals, and the
client accepts one. Work is tracked, paid in parts and reviewed both ways, and disputes go to an
admin. Managers follow everything in charts and reports.

The design principle is **thin app, smart database**. The business rules live in MySQL/MariaDB
(constraints, triggers, functions, stored procedures, views). The PHP pages collect input, call the
database and show the result.

---

## Requirements
- **XAMPP 8.2** (Apache 2.4, PHP 8.2, MariaDB 10.4). The SQL also runs on **MySQL 8.0**.
- **An internet connection** while using the app. Tailwind CSS, Chart.js and Google Fonts load from
  public CDNs.
- A modern browser (Chrome, Edge, Firefox).

## Setup (7 steps)
1. Install XAMPP and open the **XAMPP Control Panel**.
2. Start **Apache** and **MySQL**.
3. Copy this project folder into `C:\xampp\htdocs\`. Any folder name works, for example
   `C:\xampp\htdocs\pusl2019-hiremind`.
4. Open **http://localhost/phpmyadmin** → **Import** → choose `database/full_database.sql` → **Go**.
   This creates the `hiremind_db` database with all tables, routines, triggers, views and demo data,
   plus the restricted app account `hiremind_app`. Re-importing it at any time resets the demo.
5. Open **http://localhost/<your-folder-name>/app/**, for example
   `http://localhost/pusl2019-hiremind/app/`.
6. Sign in with a demo account (below).


## Demo accounts
All demo accounts share one demo password ('Password@123') . It is not published here; you can find it in the group
report (section "Demo accounts").

| Role | Email | Who |
|---|---|---|
| Freelancer | `freelancer1@hiremind.test` | Kavindu Jayasinghe — NLP engineer, has active and completed work |
| Freelancer | `freelancer2@hiremind.test` … `freelancer10@hiremind.test` | Other freelancers (`freelancer7` is **suspended**, so sign-in is refused) |
| Client | `client1@hiremind.test` | Dilini Fernando — Ceylon Fresh Mart, open project with 3 proposals |
| Client | `client2@hiremind.test` … `client10@hiremind.test` | Other clients and organisations |
| Admin | `admin1@hiremind.test`, `admin2@hiremind.test` | Platform administrators |
| Manager | `manager1@hiremind.test`, `manager2@hiremind.test` | Managers (dashboard, charts, reports) |

All people and organisations are fictional. The app connects to the database as `hiremind_app`, a
restricted account with SELECT, INSERT, UPDATE, DELETE and EXECUTE only. The import creates it, and
the app is already set up to use it, so you don't need its password.

## What each role can do
| Role | Pages |
|---|---|
| Freelancer | Dashboard · browse and filter open projects · project detail with skill match · send/withdraw proposals · assignments (progress, submit, review the client, raise a dispute) · payments and fees · skills & services · profile |
| Client | Dashboard · post a project (skills + numbered requirements) · my projects (cancel open ones) · proposals with suggested freelancers · accept · assignment (approve or request changes, pay in parts, review, dispute) · payments · profile |
| Admin | Dashboard · users (suspend/reactivate) · skills, services and categories · projects monitor with status history · payments (refund / failed) · disputes (decide, optionally cancel the assignment) · profile |
| Manager | Dashboard with 3 charts · reports in 5 tabs (projects, freelancers, clients, services & categories, payments) with a date filter and a print view · profile |

## Database objects
| Kind | Objects |
|---|---|
| Tables (17) | `users`, `freelancers`, `clients`, `ai_categories`, `skills`, `freelancer_skills`, `ai_services`, `freelancer_services`, `projects`, `project_skills`, `project_requirements` (weak entity), `proposals`, `assignments`, `payments`, `reviews`, `disputes`, `project_status_log` |
| Constraints | 17 PK · 22 FK (incl. composite subtype FKs) · 9 UNIQUE · 39 CHECK · 21 indexes |
| Functions (3) | `fn_platform_fee`, `fn_freelancer_rating`, `fn_skill_match_percent` |
| Procedures (6) | `sp_create_project`, `sp_accept_proposal`, `sp_complete_assignment`, `sp_find_freelancers_by_skills`, `sp_revenue_report`, helper `sp_refresh_assignment_balance` |
| Triggers (9) | `trg_proposals_bi`, `trg_assignments_ai`, `trg_assignments_au`, `trg_payments_bi`, `trg_payments_ai`, `trg_payments_au`, `trg_reviews_bi`, `trg_projects_bu`, `trg_projects_au` |
| Views (5) | `vw_open_projects`, `vw_freelancer_summary`, `vw_client_summary`, `vw_project_payment_summary`, `vw_category_report` |
