**Student:** [Albaraa Alsormi]  
**Project:** MuscleTech – Fitness, Anatomy & Rehabilitation Platform  
**Deliverable type:** Team deliverable (ERD, schema, SQL, connection) + individual content/seed files

### 1. Checkpoint and week

Week 07 – ERD, Database & Connection.

### 2. What must be submitted

- ERD diagram
- Database schema and SQL file
- Table relationships
- Database connection files
- Evidence of successful connection testing

### 3. Files included

| File                                         | Description                                                                      |
| -------------------------------------------- | -------------------------------------------------------------------------------- |
| `documents/ERD_MuscleTech.png`               | ERD diagram – **Team deliverable**                                               |
| `source/database/schema.sql`                 | Database structure: 22 InnoDB tables, 28 foreign keys                            |
| `source/database/muscletech.sql`             | IMPORT THIS in phpMyAdmin – structure + all content (no accounts)                |
| `source/database/demo-accounts.sql`          | Optional demo admin/user accounts for presentations (hashed passwords)           |
| `source/docs/erd/erd.png`                    | ERD diagram (image)                                                              |
| `source/docs/erd/erd.html`                   | ERD diagram (open in a browser)                                                  |
| `source/docs/erd/erd.mmd.md`                 | ERD in Mermaid format                                                            |
| `source/docs/erd/relationships.md`           | All 28 relationships with cardinality and ON DELETE rule                         |
| `source/docs/database.md`                    | Database design explanation                                                      |
| `source/config/config.php`                   | Configuration loader (credentials read from a private file, not stored here)     |
| `source/config/config.local.example.php`     | Example private DB configuration                                                 |
| `source/includes/db.php`                     | MySQLi connection + prepared-statement helpers (db_all, db_one, db_exec)         |
| `source/tests/db-connection-test.php`        | Database connection test                                                         |
| `source/database/tools/build-sql.php`        | Generates muscletech.sql from schema + seed files and validates every reference  |
| `source/database/tools/build-erd.php`        | Generates the ERD (HTML/PNG source, Mermaid, relationship table) from schema.sql |
| `source/config/.htaccess`                    | Blocks web access to the config folder                                           |
| `source/database/.htaccess`                  | Blocks web access to the database folder                                         |
| `testing-evidence/01-db-connection-test.txt` | Database connection test output (PASS)                                           |

### 4. My contribution

Lead on **database design**: designed the 22-table schema with 28 foreign keys and delete rules, the `users` / `login_attempts` tables, wrote the **MySQLi connection layer** (`includes/db.php`) and configuration loader, and the tools that generate the importable SQL file and the ERD from the schema.

Shared files (design system / layout / authentication core / database) are included so the checkpoint can be understood on its own; they are marked as team work in `MuscleTech/Main Project/docs/team-responsibilities.md`.

### 5. How to run / present

The files in `source/` are **copies** of the real files in `MuscleTech/Main Project/` (same relative paths, nothing renamed). They depend on the rest of the project, so to **run** them use the main project:

1. Copy `MuscleTech/Main Project` to `C:\wamp64\www\muscletech`.
2. Import `database/muscletech.sql` in phpMyAdmin (and optionally `database/demo-accounts.sql`).
3. Open `http://localhost/muscletech/`.

Full instructions: `MuscleTech/Main Project/README.md`.

Connection test: `php tests\db-connection-test.php` (from the main project folder) – the expected output is in `testing-evidence/01-db-connection-test.txt`.

### 6. Team or individual

Team deliverable (ERD, schema, SQL, connection) + individual content/seed files.
