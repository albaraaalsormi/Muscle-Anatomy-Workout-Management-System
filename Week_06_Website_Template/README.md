# Trainee 1 – Backend & Admin

## Week 06 – Website Template & Initial Admin Dashboard (grade weight: 7%)

**Student:** [Albaraa Alsormi,Bassam Alqasami,Ahmed Aqlan]  
**Project:** MuscleTech – Fitness, Anatomy & Rehabilitation Platform  
**Deliverable type:** Mixed: shared design system (team) + individual pages

### 1. Checkpoint and week

Week 06 – Website Template & Initial Admin Dashboard.

### 2. What must be submitted

- Initial website design and interface files
- Login page and Registration page
- User Dashboard template
- Initial Admin Dashboard
- Screenshots
- README

### 3. Files included

| File                                  | Description                                                                                                   |
| ------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| `source/assets/css/app.css`           | Teal Ocean design system: dark glass UI, components, RTL via logical properties, responsive breakpoints       |
| `source/includes/layout/header.php`   | Shared page shell: sidebar navigation (admin links only for admins), top bar, language button, flash messages |
| `source/includes/layout/footer.php`   | Shared page footer and scripts                                                                                |
| `source/assets/img/logo.svg`          | MuscleTech logo                                                                                               |
| `source/login.php`                    | Login page: CSRF, prepared statement, password_verify, throttling, session regeneration                       |
| `source/register.php`                 | Public registration – role forced to "user", password_hash, validation                                        |
| `source/admin/index.php`              | Admin Dashboard: live statistics and shortcuts                                                                |
| `source/includes/icons.php`           | Inline SVG icon set                                                                                           |
| `screenshots/01-login.png`            | Screenshot of the running application                                                                         |
| `screenshots/02-register.png`         | Screenshot of the running application                                                                         |
| `screenshots/03-login-arabic-rtl.png` | Screenshot of the running application                                                                         |
| `screenshots/34-admin-dashboard.png`  | Screenshot of the running application                                                                         |

### 4. My contribution

Built the **Login** and **Registration** pages, the **initial Admin Dashboard**, and integrated the shared **Teal Ocean design system** (`app.css`) and page layout (sidebar, top bar, language button) used by every page.

Shared files (design system / layout / authentication core / database) are included so the checkpoint can be understood on its own; they are marked as team work in `MuscleTech/Main Project/docs/team-responsibilities.md`.

### 5. How to run / present

The files in `source/` are **copies** of the real files in `MuscleTech/Main Project/` (same relative paths, nothing renamed). They depend on the rest of the project, so to **run** them use the main project:

1. Copy `MuscleTech/Main Project` to `C:\wamp64\www\muscletech`.
2. Import `database/muscletech.sql` in phpMyAdmin (and optionally `database/demo-accounts.sql`).
3. Open `http://localhost/muscletech/`.

Full instructions: `MuscleTech/Main Project/README.md`.

### 6. Team or individual

Mixed: shared design system (team) + individual pages.
