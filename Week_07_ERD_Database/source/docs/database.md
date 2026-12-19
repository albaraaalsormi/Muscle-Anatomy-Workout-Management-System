# MuscleTech – Database Design

- **DBMS:** MySQL 5.7/8.x or MariaDB 10.4+ · **Engine:** InnoDB (foreign keys, transactions) · **Charset:** `utf8mb4_unicode_ci` (Arabic + English)
- **Files:** `database/schema.sql` (structure), `database/muscletech.sql` (structure + content, import this), `database/demo-accounts.sql` (optional demo logins)
- **Diagram:** `docs/erd/erd.png` (visual ERD), `docs/erd/erd.mmd.md` (Mermaid), `docs/erd/relationships.md` (all 28 foreign keys with cardinality and delete rules)
- **Size:** 22 tables, 28 foreign keys

## Design principles
1. **Bilingual content without duplication of rows** – every translatable column exists as a pair (`name_en` / `name_ar`, `description_en` / `description_ar` …). One row = one entity in both languages.
2. **Normalised anatomy** – `muscle_groups` (14) → `muscles` (41 individual muscles) → `muscle_parts` (25 anatomical subdivisions). Exercises point to a muscle and optionally to one part.
3. **Many-to-many via link tables** – secondary muscles (`exercise_secondary_muscles`) and related muscles (`muscle_relations`, stored once per pair).
4. **Templates vs. personal copies** – ready-made programs (`workout_programs` → `workout_program_days` → `workout_program_exercises`) are *templates*. "Add to My Plans" copies them into the user-owned tables (`workout_plans` → `workout_plan_days` → `workout_plan_exercises`), so a user can edit their copy without changing the template for everybody.
5. **Actual performance is stored separately from targets** – a plan exercise stores the *target* (sets/reps/rest). Each logged workout creates a `workout_sessions` row (date, duration) and one `completed_exercises` row per exercise with the *actual* sets, reps per set and weight. All statistics are calculated from these rows.
6. **Integrity rules** – `ON DELETE CASCADE` for owned children (a plan's days, a user's sessions), `RESTRICT` for shared reference data (an exercise used by a program cannot be deleted), `SET NULL` where history must survive (deleting a plan keeps its logged sessions).

## Tables

| Group | Table | Purpose | Key columns |
|---|---|---|---|
| Users & security | `users` | Accounts for users and admins | `email` UNIQUE, `password_hash`, `role` ENUM('user','admin'), `is_active`, `preferred_lang` |
| | `login_attempts` | Failed logins for brute-force throttling | `email`, `ip_address`, `attempted_at` |
| Anatomy | `muscle_groups` | Primary groups (Chest, Back, …) | `slug` UNIQUE, `region` |
| | `muscles` | Individual / secondary muscles | `group_id` FK, `slug` UNIQUE, function/location (EN/AR), `mesh_names` (3D link) |
| | `muscle_parts` | Anatomical subdivisions (e.g. biceps long head) | `muscle_id` FK, `mesh_names` |
| | `muscle_relations` | Related muscles (pair stored once) | PK (`muscle_id`, `related_id`) |
| Exercise library | `exercise_categories` | Strength, bodyweight, core, stretching, mobility, rehab, warm-up | `slug` UNIQUE |
| | `equipment` | Barbell, dumbbells, cable, machine … | `slug` UNIQUE |
| | `exercises` | The library (143 rows) | FKs: category, equipment, `target_muscle_id`, `target_part_id`; sets/reps/rest; difficulty; instructions EN/AR; media URLs |
| | `exercise_secondary_muscles` | Secondary muscles of an exercise | PK (`exercise_id`, `muscle_id`) |
| Workout programs | `workout_programs` | Ready-made programs (8) | `split_type`, `level`, `days_per_week`, schedule |
| | `workout_program_days` | Training days | `program_id` FK, UNIQUE(`program_id`, `day_number`) |
| | `workout_program_exercises` | Ordered exercises per day | `program_day_id` FK, `exercise_id` FK, `sort_order`, sets, reps, rest |
| Rehab & mobility | `rehabilitation_programs` | Educational rehab programs (7) | `area`, difficulty, duration, frequency |
| | `rehabilitation_exercises` | Exercises of a rehab program | sets, reps/time, notes EN/AR |
| | `mobility_routines` | Daily mobility / stretching / warm-up / cool-down (5) | `routine_type`, duration |
| | `mobility_routine_exercises` | Exercises of a routine | reps/time, notes |
| Personal plans | `workout_plans` | A user's plans | `user_id` FK, `source_type` + `source_id` (where it was copied from) |
| | `workout_plan_days` | Days of a plan | `plan_id` FK, `day_number`, `title` |
| | `workout_plan_exercises` | Exercises in a plan day | target sets/reps/rest, `is_completed`, `completed_at` |
| Progress | `workout_sessions` | One logged workout | `user_id`, `plan_id`/`plan_day_id` (SET NULL), `session_date`, `duration_minutes` |
| | `completed_exercises` | Actual performance per exercise | `sets_completed`, `reps_completed`, `weight_kg`, `plan_exercise_id` |

## How requirements map to the schema
| Requirement | Supported by |
|---|---|
| Multiple admin accounts | `users.role` – any number of rows can be `admin` |
| Normal user registration | `users` (role defaults to `user`; registration never sets role) |
| Primary and secondary muscles | `exercises.target_muscle_id` + `exercise_secondary_muscles` |
| Muscle parts | `muscle_parts` + `exercises.target_part_id` |
| Demonstration media | `exercises.image_start_url`, `image_end_url`, `gif_url`, `video_url`, `media_source` + mandatory `instructions_en/ar` |
| Ready-made programs | `workout_programs` / `_days` / `_exercises` |
| Rehabilitation programs | `rehabilitation_programs` / `rehabilitation_exercises` |
| Personal plans | `workout_plans` / `_days` / `_exercises` (owned by `user_id`) |
| Actual performance | `workout_sessions` + `completed_exercises` |
| History & statistics | aggregate queries over the two tables above (`includes/progress-service.php`) |

## Content statistics (from `muscletech.sql`)
14 muscle groups · 41 muscles (33 linked to 3D meshes) · 25 parts · 48 muscle relations · 7 categories · 10 equipment types · 143 exercises (124 with verified photos, all with EN + AR instructions) · 285 secondary-muscle links · 8 workout programs / 32 days / 189 program exercises · 7 rehab programs / 50 exercises · 5 mobility routines / 32 exercises.
