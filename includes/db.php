<?php
require_once __DIR__ . '/config.php';

function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $isNew = !file_exists(DB_PATH);
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reference_code TEXT NOT NULL UNIQUE,
            submitted_at TEXT NOT NULL,

            student_first_name TEXT NOT NULL,
            student_last_name TEXT NOT NULL,
            student_dob TEXT NOT NULL,
            student_gender TEXT,
            grade_level TEXT NOT NULL,
            diagnosis TEXT,
            support_needs TEXT,

            parent_name TEXT NOT NULL,
            relationship TEXT,
            email TEXT NOT NULL,
            phone TEXT NOT NULL,
            address TEXT,

            emergency_name TEXT,
            emergency_phone TEXT,

            additional_notes TEXT,
            status TEXT NOT NULL DEFAULT 'pending'
        )");

        // Existing installs from before these columns existed. Safe to run
        // every load — if a column already exists this just throws, which
        // we ignore.
        foreach ([
            'rejection_reason TEXT',
            'screening_id INTEGER',
            'class_session TEXT',
        ] as $columnDef) {
            try {
                $pdo->exec("ALTER TABLE enrollments ADD COLUMN {$columnDef}");
            } catch (Exception $e) {
                // Column already exists — nothing to do.
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS subjects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            genre TEXT NOT NULL DEFAULT 'Academic',
            sort_order INTEGER NOT NULL DEFAULT 0
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS enrollment_subjects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            enrollment_id INTEGER NOT NULL,
            subject_id INTEGER NOT NULL,
            session TEXT NOT NULL,
            time_start TEXT NOT NULL,
            time_end TEXT NOT NULL
        )");

        // Seed a starting set of standard SPED subject areas, grouped by
        // genre, the first time this table is empty.
        $count = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
        if ($count === 0) {
            $defaults = [
                ['Functional Academics', 'Academic'],
                ['Reading Readiness', 'Academic'],
                ['Numeracy / Math Skills', 'Academic'],
                ['Speech & Language Therapy', 'Therapy'],
                ['Occupational Therapy', 'Therapy'],
                ['Physical Therapy', 'Therapy'],
                ['Behavior Intervention', 'Therapy'],
                ['Activities of Daily Living (ADL)', 'Life Skills'],
                ['Social Skills Training', 'Life Skills'],
                ['Vocational Skills', 'Life Skills'],
                ['Adaptive Physical Education', 'Physical'],
                ['Sensory Integration', 'Physical'],
                ['Music Therapy', 'Enrichment'],
                ['Art Therapy', 'Enrichment'],
                ['Assistive Technology / Computer Skills', 'Enrichment'],
            ];
            $stmt = $pdo->prepare('INSERT INTO subjects (name, genre, sort_order) VALUES (?, ?, ?)');
            foreach ($defaults as $i => $d) {
                $stmt->execute([$d[0], $d[1], $i]);
            }
        }
    }
    return $pdo;
}

function make_reference_code(): string {
    return 'TGA-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

/**
 * The fixed one-hour time blocks a subject can be scheduled into, for a
 * given class session. Morning runs 7:00–11:00 (four blocks), afternoon
 * runs 1:00–4:00 (three blocks) — matching the two session choices on
 * the enrollment form.
 */
function class_time_blocks(string $session): array {
    if ($session === 'morning') {
        return [
            ['07:00', '08:00'],
            ['08:00', '09:00'],
            ['09:00', '10:00'],
            ['10:00', '11:00'],
        ];
    }
    if ($session === 'afternoon') {
        return [
            ['13:00', '14:00'],
            ['14:00', '15:00'],
            ['15:00', '16:00'],
        ];
    }
    return [];
}

/** Human-readable label for a 24h "HH:MM" time, e.g. "07:00" -> "7:00 AM". */
function format_time_block(string $t): string {
    $ts = strtotime($t);
    return $ts === false ? $t : date('g:i A', $ts);
}