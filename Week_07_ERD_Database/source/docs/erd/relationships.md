# Table relationships

Generated from `database/schema.sql`. Every relationship is one-to-many (1:N); many-to-many relationships are implemented through link tables (`exercise_secondary_muscles`, `muscle_relations`).

| Child table (FK) | Column | Parent table (PK) | Cardinality | On delete |
|---|---|---|---|---|
| muscles | group_id | muscle_groups.id | muscle_groups 1 — N muscles | RESTRICT |
| muscle_parts | muscle_id | muscles.id | muscles 1 — N muscle_parts | CASCADE |
| muscle_relations | muscle_id | muscles.id | muscles 1 — N muscle_relations | CASCADE |
| muscle_relations | related_id | muscles.id | muscles 1 — N muscle_relations | CASCADE |
| exercises | category_id | exercise_categories.id | exercise_categories 1 — N exercises | RESTRICT |
| exercises | equipment_id | equipment.id | equipment 1 — N exercises | RESTRICT |
| exercises | target_muscle_id | muscles.id | muscles 1 — N exercises | RESTRICT |
| exercises | target_part_id | muscle_parts.id | muscle_parts 1 — N exercises | SET NULL |
| exercise_secondary_muscles | exercise_id | exercises.id | exercises 1 — N exercise_secondary_muscles | CASCADE |
| exercise_secondary_muscles | muscle_id | muscles.id | muscles 1 — N exercise_secondary_muscles | CASCADE |
| workout_program_days | program_id | workout_programs.id | workout_programs 1 — N workout_program_days | CASCADE |
| workout_program_exercises | program_day_id | workout_program_days.id | workout_program_days 1 — N workout_program_exercises | CASCADE |
| workout_program_exercises | exercise_id | exercises.id | exercises 1 — N workout_program_exercises | RESTRICT |
| rehabilitation_exercises | program_id | rehabilitation_programs.id | rehabilitation_programs 1 — N rehabilitation_exercises | CASCADE |
| rehabilitation_exercises | exercise_id | exercises.id | exercises 1 — N rehabilitation_exercises | RESTRICT |
| mobility_routine_exercises | routine_id | mobility_routines.id | mobility_routines 1 — N mobility_routine_exercises | CASCADE |
| mobility_routine_exercises | exercise_id | exercises.id | exercises 1 — N mobility_routine_exercises | RESTRICT |
| workout_plans | user_id | users.id | users 1 — N workout_plans | CASCADE |
| workout_plan_days | plan_id | workout_plans.id | workout_plans 1 — N workout_plan_days | CASCADE |
| workout_plan_exercises | plan_day_id | workout_plan_days.id | workout_plan_days 1 — N workout_plan_exercises | CASCADE |
| workout_plan_exercises | exercise_id | exercises.id | exercises 1 — N workout_plan_exercises | RESTRICT |
| workout_sessions | user_id | users.id | users 1 — N workout_sessions | CASCADE |
| workout_sessions | plan_id | workout_plans.id | workout_plans 1 — N workout_sessions | SET NULL |
| workout_sessions | plan_day_id | workout_plan_days.id | workout_plan_days 1 — N workout_sessions | SET NULL |
| completed_exercises | session_id | workout_sessions.id | workout_sessions 1 — N completed_exercises | CASCADE |
| completed_exercises | user_id | users.id | users 1 — N completed_exercises | CASCADE |
| completed_exercises | exercise_id | exercises.id | exercises 1 — N completed_exercises | RESTRICT |
| completed_exercises | plan_exercise_id | workout_plan_exercises.id | workout_plan_exercises 1 — N completed_exercises | SET NULL |
