-- =====================================================================
-- MuscleTech – Fitness, Anatomy & Rehabilitation Platform
-- Database schema (structure only).
-- Compatible with MySQL 5.7+/8.x and MariaDB 10.4+ (as shipped with WAMP).
-- Engine: InnoDB (foreign keys)   Charset: utf8mb4 (Arabic + English)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. Users & security
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS completed_exercises;
DROP TABLE IF EXISTS workout_sessions;
DROP TABLE IF EXISTS workout_plan_exercises;
DROP TABLE IF EXISTS workout_plan_days;
DROP TABLE IF EXISTS workout_plans;
DROP TABLE IF EXISTS mobility_routine_exercises;
DROP TABLE IF EXISTS mobility_routines;
DROP TABLE IF EXISTS rehabilitation_exercises;
DROP TABLE IF EXISTS rehabilitation_programs;
DROP TABLE IF EXISTS workout_program_exercises;
DROP TABLE IF EXISTS workout_program_days;
DROP TABLE IF EXISTS workout_programs;
DROP TABLE IF EXISTS exercise_secondary_muscles;
DROP TABLE IF EXISTS exercises;
DROP TABLE IF EXISTS equipment;
DROP TABLE IF EXISTS exercise_categories;
DROP TABLE IF EXISTS muscle_relations;
DROP TABLE IF EXISTS muscle_parts;
DROP TABLE IF EXISTS muscles;
DROP TABLE IF EXISTS muscle_groups;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name       VARCHAR(100) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,              -- password_hash() output, never plain text
    role            ENUM('user','admin') NOT NULL DEFAULT 'user',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    preferred_lang  ENUM('en','ar') NOT NULL DEFAULT 'en',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at   DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed-login throttling (brute-force protection)
CREATE TABLE login_attempts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email         VARCHAR(190) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Anatomy: groups -> individual muscles -> anatomical parts
-- ---------------------------------------------------------------------
CREATE TABLE muscle_groups (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug            VARCHAR(60)  NOT NULL,
    name_en         VARCHAR(100) NOT NULL,
    name_ar         VARCHAR(100) NOT NULL,
    region          ENUM('upper','core','lower') NOT NULL,
    description_en  TEXT NULL,
    description_ar  TEXT NULL,
    sort_order      SMALLINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_muscle_groups_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE muscles (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    group_id        INT UNSIGNED NOT NULL,
    slug            VARCHAR(80)  NOT NULL,
    name_en         VARCHAR(120) NOT NULL,
    name_ar         VARCHAR(120) NOT NULL,
    latin_name      VARCHAR(120) NULL,
    description_en  TEXT NULL,
    description_ar  TEXT NULL,
    function_en     TEXT NULL,
    function_ar     TEXT NULL,
    location_en     TEXT NULL,
    location_ar     TEXT NULL,
    -- Comma-separated mesh base names in the GLB model (without "Left/Right").
    -- NULL = deep muscle that is not a separate mesh in the superficial model.
    mesh_names      VARCHAR(500) NULL,
    sort_order      SMALLINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_muscles_slug (slug),
    KEY idx_muscles_group (group_id),
    CONSTRAINT fk_muscles_group FOREIGN KEY (group_id) REFERENCES muscle_groups(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE muscle_parts (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    muscle_id       INT UNSIGNED NOT NULL,
    name_en         VARCHAR(120) NOT NULL,
    name_ar         VARCHAR(120) NOT NULL,
    description_en  TEXT NULL,
    description_ar  TEXT NULL,
    mesh_names      VARCHAR(300) NULL,
    sort_order      SMALLINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_parts_muscle (muscle_id),
    CONSTRAINT fk_parts_muscle FOREIGN KEY (muscle_id) REFERENCES muscles(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Related muscles (synergists / neighbours). Stored once per pair (muscle_id < related_id).
CREATE TABLE muscle_relations (
    muscle_id       INT UNSIGNED NOT NULL,
    related_id      INT UNSIGNED NOT NULL,
    PRIMARY KEY (muscle_id, related_id),
    KEY idx_rel_related (related_id),
    CONSTRAINT fk_rel_muscle  FOREIGN KEY (muscle_id)  REFERENCES muscles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rel_related FOREIGN KEY (related_id) REFERENCES muscles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Exercise library
-- ---------------------------------------------------------------------
CREATE TABLE exercise_categories (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug            VARCHAR(60)  NOT NULL,
    name_en         VARCHAR(100) NOT NULL,
    name_ar         VARCHAR(100) NOT NULL,
    description_en  TEXT NULL,
    description_ar  TEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipment (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug            VARCHAR(60)  NOT NULL,
    name_en         VARCHAR(100) NOT NULL,
    name_ar         VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_equipment_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exercises (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug             VARCHAR(100) NOT NULL,
    category_id      INT UNSIGNED NOT NULL,
    equipment_id     INT UNSIGNED NOT NULL,
    target_muscle_id INT UNSIGNED NOT NULL,
    target_part_id   INT UNSIGNED NULL,
    name_en          VARCHAR(150) NOT NULL,
    name_ar          VARCHAR(150) NOT NULL,
    description_en   TEXT NULL,
    description_ar   TEXT NULL,
    instructions_en  TEXT NOT NULL,                     -- one step per line
    instructions_ar  TEXT NOT NULL,
    default_sets     TINYINT UNSIGNED NOT NULL DEFAULT 3,
    default_reps     VARCHAR(30) NOT NULL DEFAULT '10',  -- e.g. "8-12" or "30 sec"
    rest_seconds     SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    difficulty       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    -- Demonstration media (all optional; written instructions are always present)
    image_start_url  VARCHAR(500) NULL,
    image_end_url    VARCHAR(500) NULL,
    gif_url          VARCHAR(500) NULL,
    video_url        VARCHAR(500) NULL,
    media_source     VARCHAR(255) NULL,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_exercises_slug (slug),
    KEY idx_ex_category (category_id),
    KEY idx_ex_equipment (equipment_id),
    KEY idx_ex_target (target_muscle_id),
    KEY idx_ex_part (target_part_id),
    KEY idx_ex_difficulty (difficulty),
    CONSTRAINT fk_ex_category  FOREIGN KEY (category_id)      REFERENCES exercise_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ex_equipment FOREIGN KEY (equipment_id)     REFERENCES equipment(id)           ON DELETE RESTRICT,
    CONSTRAINT fk_ex_target    FOREIGN KEY (target_muscle_id) REFERENCES muscles(id)             ON DELETE RESTRICT,
    CONSTRAINT fk_ex_part      FOREIGN KEY (target_part_id)   REFERENCES muscle_parts(id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Many-to-many: secondary muscles worked by an exercise
CREATE TABLE exercise_secondary_muscles (
    exercise_id     INT UNSIGNED NOT NULL,
    muscle_id       INT UNSIGNED NOT NULL,
    PRIMARY KEY (exercise_id, muscle_id),
    KEY idx_esm_muscle (muscle_id),
    CONSTRAINT fk_esm_exercise FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    CONSTRAINT fk_esm_muscle   FOREIGN KEY (muscle_id)   REFERENCES muscles(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Ready-made workout programs
-- ---------------------------------------------------------------------
CREATE TABLE workout_programs (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug            VARCHAR(100) NOT NULL,
    name_en         VARCHAR(150) NOT NULL,
    name_ar         VARCHAR(150) NOT NULL,
    split_type      ENUM('ppl','upper_lower','full_body','strength') NOT NULL,
    level           ENUM('beginner','intermediate','advanced') NOT NULL,
    days_per_week   TINYINT UNSIGNED NOT NULL,
    duration_weeks  TINYINT UNSIGNED NOT NULL DEFAULT 8,
    description_en  TEXT NULL,
    description_ar  TEXT NULL,
    schedule_en     VARCHAR(255) NULL,                   -- e.g. "Mon / Wed / Fri"
    schedule_ar     VARCHAR(255) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_programs_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workout_program_days (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    program_id      INT UNSIGNED NOT NULL,
    day_number      TINYINT UNSIGNED NOT NULL,
    title_en        VARCHAR(150) NOT NULL,
    title_ar        VARCHAR(150) NOT NULL,
    focus_en        VARCHAR(255) NULL,
    focus_ar        VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_program_day (program_id, day_number),
    CONSTRAINT fk_wpd_program FOREIGN KEY (program_id) REFERENCES workout_programs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workout_program_exercises (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    program_day_id  INT UNSIGNED NOT NULL,
    exercise_id     INT UNSIGNED NOT NULL,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    sets            TINYINT UNSIGNED NOT NULL,
    reps            VARCHAR(30) NOT NULL,
    rest_seconds    SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_wpe_day (program_day_id),
    KEY idx_wpe_exercise (exercise_id),
    CONSTRAINT fk_wpe_day      FOREIGN KEY (program_day_id) REFERENCES workout_program_days(id) ON DELETE CASCADE,
    CONSTRAINT fk_wpe_exercise FOREIGN KEY (exercise_id)    REFERENCES exercises(id)            ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Rehabilitation (educational) programs
-- ---------------------------------------------------------------------
CREATE TABLE rehabilitation_programs (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug             VARCHAR(100) NOT NULL,
    area             ENUM('lower_back','neck','knee','shoulder','posture','flexibility','mobility') NOT NULL,
    name_en          VARCHAR(150) NOT NULL,
    name_ar          VARCHAR(150) NOT NULL,
    description_en   TEXT NULL,
    description_ar   TEXT NULL,
    difficulty       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    frequency_en     VARCHAR(150) NULL,
    frequency_ar     VARCHAR(150) NULL,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rehab_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rehabilitation_exercises (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    program_id      INT UNSIGNED NOT NULL,
    exercise_id     INT UNSIGNED NOT NULL,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    sets            TINYINT UNSIGNED NOT NULL DEFAULT 2,
    reps            VARCHAR(30) NOT NULL,                -- reps or hold time, e.g. "10" / "30 sec"
    notes_en        VARCHAR(255) NULL,
    notes_ar        VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_rx_program (program_id),
    KEY idx_rx_exercise (exercise_id),
    CONSTRAINT fk_rx_program  FOREIGN KEY (program_id)  REFERENCES rehabilitation_programs(id) ON DELETE CASCADE,
    CONSTRAINT fk_rx_exercise FOREIGN KEY (exercise_id) REFERENCES exercises(id)               ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Daily mobility & wellness routines
-- ---------------------------------------------------------------------
CREATE TABLE mobility_routines (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug             VARCHAR(100) NOT NULL,
    routine_type     ENUM('daily_mobility','stretching','warmup','cooldown') NOT NULL,
    name_en          VARCHAR(150) NOT NULL,
    name_ar          VARCHAR(150) NOT NULL,
    description_en   TEXT NULL,
    description_ar   TEXT NULL,
    difficulty       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_mobility_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mobility_routine_exercises (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    routine_id      INT UNSIGNED NOT NULL,
    exercise_id     INT UNSIGNED NOT NULL,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    reps            VARCHAR(30) NOT NULL,                -- e.g. "10 each side" / "45 sec"
    notes_en        VARCHAR(255) NULL,
    notes_ar        VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_mre_routine (routine_id),
    KEY idx_mre_exercise (exercise_id),
    CONSTRAINT fk_mre_routine  FOREIGN KEY (routine_id)  REFERENCES mobility_routines(id) ON DELETE CASCADE,
    CONSTRAINT fk_mre_exercise FOREIGN KEY (exercise_id) REFERENCES exercises(id)         ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Personal plans (owned by one user)
-- ---------------------------------------------------------------------
CREATE TABLE workout_plans (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    name            VARCHAR(150) NOT NULL,
    description     TEXT NULL,
    source_type     ENUM('custom','workout_program','rehab_program','mobility_routine') NOT NULL DEFAULT 'custom',
    source_id       INT UNSIGNED NULL,                   -- id in the source table (informational)
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_plans_user (user_id),
    CONSTRAINT fk_plans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workout_plan_days (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_id         INT UNSIGNED NOT NULL,
    day_number      TINYINT UNSIGNED NOT NULL,
    title           VARCHAR(150) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_wpld_plan (plan_id),
    CONSTRAINT fk_wpld_plan FOREIGN KEY (plan_id) REFERENCES workout_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workout_plan_exercises (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_day_id     INT UNSIGNED NOT NULL,
    exercise_id     INT UNSIGNED NOT NULL,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    target_sets     TINYINT UNSIGNED NOT NULL DEFAULT 3,
    target_reps     VARCHAR(30) NOT NULL DEFAULT '10',
    rest_seconds    SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    is_completed    TINYINT(1) NOT NULL DEFAULT 0,
    completed_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_wple_day (plan_day_id),
    KEY idx_wple_exercise (exercise_id),
    CONSTRAINT fk_wple_day      FOREIGN KEY (plan_day_id) REFERENCES workout_plan_days(id) ON DELETE CASCADE,
    CONSTRAINT fk_wple_exercise FOREIGN KEY (exercise_id) REFERENCES exercises(id)         ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Progress tracking (actual performance)
-- ---------------------------------------------------------------------
CREATE TABLE workout_sessions (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL,
    plan_id          INT UNSIGNED NULL,
    plan_day_id      INT UNSIGNED NULL,
    session_date     DATE NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    notes            VARCHAR(500) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ws_user_date (user_id, session_date),
    KEY idx_ws_plan (plan_id),
    KEY idx_ws_day (plan_day_id),
    CONSTRAINT fk_ws_user FOREIGN KEY (user_id)     REFERENCES users(id)             ON DELETE CASCADE,
    CONSTRAINT fk_ws_plan FOREIGN KEY (plan_id)     REFERENCES workout_plans(id)     ON DELETE SET NULL,
    CONSTRAINT fk_ws_day  FOREIGN KEY (plan_day_id) REFERENCES workout_plan_days(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE completed_exercises (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id        INT UNSIGNED NOT NULL,
    user_id           INT UNSIGNED NOT NULL,
    exercise_id       INT UNSIGNED NOT NULL,
    plan_exercise_id  INT UNSIGNED NULL,
    sets_completed    TINYINT UNSIGNED NOT NULL,
    reps_completed    SMALLINT UNSIGNED NOT NULL,         -- reps per set
    weight_kg         DECIMAL(6,2) NOT NULL DEFAULT 0,    -- 0 = bodyweight
    completed_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ce_session (session_id),
    KEY idx_ce_user_ex (user_id, exercise_id),
    KEY idx_ce_plan_ex (plan_exercise_id),
    CONSTRAINT fk_ce_session  FOREIGN KEY (session_id)       REFERENCES workout_sessions(id)       ON DELETE CASCADE,
    CONSTRAINT fk_ce_user     FOREIGN KEY (user_id)          REFERENCES users(id)                  ON DELETE CASCADE,
    CONSTRAINT fk_ce_exercise FOREIGN KEY (exercise_id)      REFERENCES exercises(id)              ON DELETE RESTRICT,
    CONSTRAINT fk_ce_plan_ex  FOREIGN KEY (plan_exercise_id) REFERENCES workout_plan_exercises(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
