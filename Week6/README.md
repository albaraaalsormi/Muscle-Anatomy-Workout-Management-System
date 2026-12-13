# Trainee 3 – Programs & Rehabilitation
## Week 06 – Website Template & Initial Admin Dashboard  (grade weight: 7%)

**Student:** [Student Name]  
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
| File | Description |
|---|---|
| `source/assets/css/app.css` | Teal Ocean design system: dark glass UI, components, RTL via logical properties, responsive breakpoints |
| `source/includes/layout/header.php` | Shared page shell: sidebar navigation (admin links only for admins), top bar, language button, flash messages |
| `source/includes/layout/footer.php` | Shared page footer and scripts |
| `source/assets/img/logo.svg` | MuscleTech logo |
| `source/dashboard/index.php` | User dashboard: real statistics, activity chart, active plans, recent sessions |
| `source/programs/index.php` | Workout programs list with level/split filters |
| `source/plans/index.php` | My Plans list + create plan form |
| `source/assets/js/app.js` | Mobile menu, delete confirmations, AJAX completion toggle, workout-log rows, demo pause |
| `screenshots/04-user-dashboard.png` | Screenshot of the running application |
| `screenshots/12-workout-programs.png` | Screenshot of the running application |
| `screenshots/18-my-plans.png` | Screenshot of the running application |
| `screenshots/30-mobile-dashboard.png` | Screenshot of the running application |

### 4. My contribution
Designed the **User Dashboard template** (statistic tiles, activity chart, active plans, recent sessions, quick links) and the **Workout Programs** and **My Plans** page templates.

Shared files (design system / layout / authentication core / database) are included so the checkpoint can be understood on its own; they are marked as team work in `MuscleTech/Main Project/docs/team-responsibilities.md`.

### 5. How to run / present
The files in `source/` are **copies** of the real files in `MuscleTech/Main Project/` (same relative paths, nothing renamed). They depend on the rest of the project, so to **run** them use the main project:

1. Copy `MuscleTech/Main Project` to `C:\wamp64\www\muscletech`.
2. Import `database/muscletech.sql` in phpMyAdmin (and optionally `database/demo-accounts.sql`).
3. Open `http://localhost/muscletech/`.

Full instructions: `MuscleTech/Main Project/README.md`.

### 6. Team or individual
Mixed: shared design system (team) + individual pages.
