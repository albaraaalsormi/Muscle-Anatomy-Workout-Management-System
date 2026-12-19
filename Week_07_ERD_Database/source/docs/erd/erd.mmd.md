# MuscleTech ERD (Mermaid)

Generated from `database/schema.sql` by `database/tools/build-erd.php`. Paste the block into https://mermaid.live or view it on GitHub.

```mermaid
erDiagram
    muscle_groups ||--o{ muscles : "group_id"
    muscles ||--o{ muscle_parts : "muscle_id"
    muscles ||--o{ muscle_relations : "muscle_id"
    muscles ||--o{ muscle_relations : "related_id"
    exercise_categories ||--o{ exercises : "category_id"
    equipment ||--o{ exercises : "equipment_id"
    muscles ||--o{ exercises : "target_muscle_id"
    muscle_parts |o--o{ exercises : "target_part_id"
    exercises ||--o{ exercise_secondary_muscles : "exercise_id"
    muscles ||--o{ exercise_secondary_muscles : "muscle_id"
    workout_programs ||--o{ workout_program_days : "program_id"
    workout_program_days ||--o{ workout_program_exercises : "program_day_id"
    exercises ||--o{ workout_program_exercises : "exercise_id"
    rehabilitation_programs ||--o{ rehabilitation_exercises : "program_id"
    exercises ||--o{ rehabilitation_exercises : "exercise_id"
    mobility_routines ||--o{ mobility_routine_exercises : "routine_id"
    exercises ||--o{ mobility_routine_exercises : "exercise_id"
    users ||--o{ workout_plans : "user_id"
    workout_plans ||--o{ workout_plan_days : "plan_id"
    workout_plan_days ||--o{ workout_plan_exercises : "plan_day_id"
    exercises ||--o{ workout_plan_exercises : "exercise_id"
    users ||--o{ workout_sessions : "user_id"
    workout_plans |o--o{ workout_sessions : "plan_id"
    workout_plan_days |o--o{ workout_sessions : "plan_day_id"
    workout_sessions ||--o{ completed_exercises : "session_id"
    users ||--o{ completed_exercises : "user_id"
    exercises ||--o{ completed_exercises : "exercise_id"
    workout_plan_exercises |o--o{ completed_exercises : "plan_exercise_id"
    users {
        int id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        enum role
        tinyint is_active
        enum preferred_lang
        datetime created_at
        datetime last_login_at
    }
    login_attempts {
        int id PK
        varchar email
        varchar ip_address
        datetime attempted_at
    }
    muscle_groups {
        int id PK
        varchar slug UK
        varchar name_en
        varchar name_ar
        enum region
        text description_en
        text description_ar
        smallint sort_order
    }
    muscles {
        int id PK
        int group_id FK
        varchar slug UK
        varchar name_en
        varchar name_ar
        varchar latin_name
        text description_en
        text description_ar
        text function_en
        text function_ar
        text location_en
        text location_ar
        varchar mesh_names
        smallint sort_order
    }
    muscle_parts {
        int id PK
        int muscle_id FK
        varchar name_en
        varchar name_ar
        text description_en
        text description_ar
        varchar mesh_names
        smallint sort_order
    }
    muscle_relations {
        int muscle_id PK,FK
        int related_id PK,FK
    }
    exercise_categories {
        int id PK
        varchar slug UK
        varchar name_en
        varchar name_ar
        text description_en
        text description_ar
    }
    equipment {
        int id PK
        varchar slug UK
        varchar name_en
        varchar name_ar
    }
    exercises {
        int id PK
        varchar slug UK
        int category_id FK
        int equipment_id FK
        int target_muscle_id FK
        int target_part_id FK
        varchar name_en
        varchar name_ar
        text description_en
        text description_ar
        text instructions_en
        text instructions_ar
        tinyint default_sets
        varchar default_reps
        smallint rest_seconds
        enum difficulty
        varchar image_start_url
        varchar image_end_url
        varchar gif_url
        varchar video_url
        varchar media_source
        tinyint is_active
        datetime created_at
    }
    exercise_secondary_muscles {
        int exercise_id PK,FK
        int muscle_id PK,FK
    }
    workout_programs {
        int id PK
        varchar slug UK
        varchar name_en
        varchar name_ar
        enum split_type
        enum level
        tinyint days_per_week
        tinyint duration_weeks
        text description_en
        text description_ar
        varchar schedule_en
        varchar schedule_ar
        tinyint is_active
        datetime created_at
    }
    workout_program_days {
        int id PK
        int program_id FK
        tinyint day_number
        varchar title_en
        varchar title_ar
        varchar focus_en
        varchar focus_ar
    }
    workout_program_exercises {
        int id PK
        int program_day_id FK
        int exercise_id FK
        smallint sort_order
        tinyint sets
        varchar reps
        smallint rest_seconds
    }
    rehabilitation_programs {
        int id PK
        varchar slug UK
        enum area
        varchar name_en
        varchar name_ar
        text description_en
        text description_ar
        enum difficulty
        smallint duration_minutes
        varchar frequency_en
        varchar frequency_ar
        tinyint is_active
    }
    rehabilitation_exercises {
        int id PK
        int program_id FK
        int exercise_id FK
        smallint sort_order
        tinyint sets
        varchar reps
        varchar notes_en
        varchar notes_ar
    }
    mobility_routines {
        int id PK
        varchar slug UK
        enum routine_type
        varchar name_en
        varchar name_ar
        text description_en
        text description_ar
        enum difficulty
        smallint duration_minutes
        tinyint is_active
    }
    mobility_routine_exercises {
        int id PK
        int routine_id FK
        int exercise_id FK
        smallint sort_order
        varchar reps
        varchar notes_en
        varchar notes_ar
    }
    workout_plans {
        int id PK
        int user_id FK
        varchar name
        text description
        enum source_type
        int source_id
        tinyint is_active
        datetime created_at
        datetime updated_at
    }
    workout_plan_days {
        int id PK
        int plan_id FK
        tinyint day_number
        varchar title
    }
    workout_plan_exercises {
        int id PK
        int plan_day_id FK
        int exercise_id FK
        smallint sort_order
        tinyint target_sets
        varchar target_reps
        smallint rest_seconds
        tinyint is_completed
        datetime completed_at
    }
    workout_sessions {
        int id PK
        int user_id FK
        int plan_id FK
        int plan_day_id FK
        date session_date
        smallint duration_minutes
        varchar notes
        datetime created_at
    }
    completed_exercises {
        int id PK
        int session_id FK
        int user_id FK
        int exercise_id FK
        int plan_exercise_id FK
        tinyint sets_completed
        smallint reps_completed
        decimal weight_kg
        datetime completed_at
    }
```
