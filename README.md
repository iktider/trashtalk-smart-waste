# TrashTalk - Smart Waste Management System
CSE311 Database System project | HTML + CSS + PHP + JavaScript | MySQL (two databases)

## Technology rule
The whole project uses **only HTML, CSS, JavaScript, PHP and SQL (MySQL)**. No frameworks and no libraries: no Bootstrap, jQuery, Chart.js, Tailwind or React, no Node.js or Python in the project, and no CDN files. Charts are drawn with plain JavaScript (canvas or SVG). Icons are plain characters or inline SVG.

## 1. Run it on your computer (every member does this first)
1. Install XAMPP. Start **Apache** and **MySQL**.
2. Put this folder in `C:\xampp\htdocs\` so the path is `C:\xampp\htdocs\trashtalk\`.
3. Open phpMyAdmin (http://localhost/phpmyadmin) -> **Import** these files **in this order**:
   1. `database/01_trashtalk_main.sql`
   2. `database/02_trashtalk_engage.sql`
   3. `database/03_triggers.sql`
   4. `database/04_seed_data.sql`
4. Open http://localhost/trashtalk/
5. If your MySQL has a password or the folder name is different, edit `config/config.php` (DB_PASS, BASE_URL).

Demo logins (change before the final demo):

| Role | Login | Password |
|---|---|---|
| Admin | username `admin` | `Admin@123` |
| Citizen | `demo@trashtalk.test` | `User@123` |
| Collector | phone `01700000000` | `Collector@123` |

Before the real login page exists, open `http://localhost/trashtalk/dev_login.php?role=user` (or `admin`, `collector`) to log in as the demo account. **Delete `dev_login.php` before the final demo.**

To reset all data, import the four SQL files again in the same order.

## 2. Two databases, one link
* `trashtalk_main`   : users, admins, collectors, areas, waste_types, collector_waste_types, waste_reports, collector_dispatch, report_status_log, report_feedback, **rewards**, password_resets (12 tables)
* `trashtalk_engage` : **rewards**, points_ledger, reward_items, reward_redemptions, badges, user_badges, cleanup_events, event_participants, notifications, collection_schedules, recycling_tips (11 tables)
* The two `rewards` tables are linked by triggers (`database/03_triggers.sql`). Write ONLY to `trashtalk_main.rewards`; MySQL copies the change to `trashtalk_engage.rewards`. Never write to the engage copy.
* Cross-database query: write the database name before the table, e.g. `trashtalk_engage.points_ledger`.
* Never `DELETE FROM users`. Deactivate the user instead (status = inactive).

## 3. Who owns what
| Member | Part | Main files |
|---|---|---|
| 1 | Core, security, master data | `config/`, `includes/auth.php`, `functions.php`, `header/footer/navbar`, `login/register/reset`, `index.php` (landing page, already built), `admin/users`, `areas`, `waste_types`, `recycling_tips` |
| 2 | Citizen reporting and report management | `citizen/dashboard`, `report_new`, `report_list`, `report_view`, `feedback_save`, `admin/reports`, `report_view`, `report_action`, `feedback`, `includes/report_helper.php` |
| 3 | Collectors, dispatch, schedules, analytics | `includes/dispatch_helper.php`, `admin/collectors`, `collector_form`, `assign_collector`, `schedules`, `analytics`, `dashboard`, `collector/*`, `api/chart_data.php` |
| 4 | Rewards, events, badges, notifications | `includes/rewards_helper.php`, `notification_helper.php`, `citizen/rewards`, `redeem`, `leaderboard`, `events`, `notifications.php`, `admin/reward_items`, `redemptions`, `events`, `event_form`, `event_attendance`, `badges` |

Every file starts with a comment block: OWNER, PURPOSE, TABLES, USES and a numbered TODO list. **Follow the TODO list.**

## 4. Rules
* Edit ONLY your own files. A change in someone else's file goes through that member.
* Print every database value with `e()`. Put `csrf_field()` in every POST form and call `csrf_verify()` in the handler.
* Use PDO prepared statements (`?`). Never put variables inside the SQL text.
* Change a report status ONLY with `change_report_status()`. Give points ONLY with `add_points()`. Send messages ONLY with `notify()`.
* Your own CSS goes in your own file (`reports.css`, `dispatch.css`, `engage.css`), loaded with `$extraCss`.

## 5. Check your work before you push (every member)
Run the security scan from the project folder. It checks the team rules automatically (CSRF fields, `e()`, prepared statements,
`require_login()`, status / points / rewards rules, no libraries) and the health of the two databases:
```
C:\xampp\php\php.exe tools\security_check.php
```
Fix every **FAIL** before you open a Pull Request. A **WARN** is worth a look (it can be a false alarm).

## 6. Before the final demo (Member 1 coordinates)
1. Delete `dev_login.php`.
2. Change `ADMIN_SECRET_KEY` in `config/config.php`.
3. Change the demo passwords (admin, demo citizen, demo collector):
```
C:\xampp\php\php.exe tools\set_password.php admin admin "NewAdminPass1"
C:\xampp\php\php.exe tools\set_password.php user demo@trashtalk.test "NewCitizenPass1"
C:\xampp\php\php.exe tools\set_password.php collector 01700000000 "NewCollectorPass1"
```
4. Run the strict check; it must end with `0 FAIL`:
```
C:\xampp\php\php.exe tools\security_check.php --demo
```
5. Re-run the integration checklist from the roadmap.

## 7. Git (recommended)
`main` is always working. Each member works on a branch (`member1-core`, `member2-reports`, `member3-dispatch`, `member4-rewards`), pushes often, and merges into `main` only after the integration checklist in the roadmap passes.
