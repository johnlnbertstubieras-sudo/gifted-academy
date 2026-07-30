<?php
/**
 * Shared MySQL connection for the screening system (the `screenings` and
 * `screening_questions` tables). This is intentionally separate from
 * includes/db.php, which is SQLite and backs enrollments/subjects — the
 * screening questionnaire has always lived in its own MySQL database
 * (see the original inline connection code that used to live at the top
 * of screening.php).
 *
 * Both screening.php and admin.php now share this single connection
 * function instead of each opening/duplicating their own.
 */

function get_screening_conn(): mysqli {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $conn = new mysqli('localhost', 'root', '', 'gifted_academy');
        $conn->set_charset('utf8mb4');

        // Full legacy-compatible schema (q1..q7 kept so older rows are
        // never orphaned), plus answers_json for the new dynamic
        // question system.
        $conn->query(
            'CREATE TABLE IF NOT EXISTS screenings (
                id             INT AUTO_INCREMENT PRIMARY KEY,
                child_name     VARCHAR(255) NOT NULL,
                birthdate      DATE NULL,
                age            TINYINT UNSIGNED NOT NULL,
                disabilities   TEXT,
                answers_json   TEXT,
                total_score    TINYINT UNSIGNED NOT NULL,
                severity_level VARCHAR(20) NOT NULL,
                q1             TINYINT UNSIGNED NULL,
                q2             TINYINT UNSIGNED NULL,
                q3             TINYINT UNSIGNED NULL,
                q4             TINYINT UNSIGNED NULL,
                q5             TINYINT UNSIGNED NULL,
                q6             TINYINT UNSIGNED NULL,
                q7             TINYINT UNSIGNED NULL,
                created_at     DATETIME DEFAULT CURRENT_TIMESTAMP
            )'
        );

        // Existing installs from before answers_json existed.
        try {
            $conn->query('ALTER TABLE screenings ADD COLUMN answers_json TEXT NULL AFTER disabilities');
        } catch (mysqli_sql_exception $e) {
            if ($conn->errno !== 1060) { // 1060 = Duplicate column name
                throw $e;
            }
        }

        // Existing installs from before birthdate existed (older schema
        // only stored age, not date of birth).
        try {
            $conn->query('ALTER TABLE screenings ADD COLUMN birthdate DATE NULL AFTER child_name');
        } catch (mysqli_sql_exception $e) {
            if ($conn->errno !== 1060) { // 1060 = Duplicate column name
                throw $e;
            }
        }

        $conn->query(
            'CREATE TABLE IF NOT EXISTS screening_questions (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                label      VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )'
        );

        // Seed with the original fixed 7 questions the first time this
        // table is created, so existing installs keep the exact same
        // screening form they had before questions became editable.
        $res = $conn->query('SELECT COUNT(*) AS c FROM screening_questions');
        $row = $res->fetch_assoc();
        if ((int) $row['c'] === 0) {
            $defaults = [
                'Communication difficulty',
                'Social interaction difficulty',
                'Learning difficulty',
                'Self-care difficulty',
                'Behavior regulation difficulty',
                'Mobility / physical access difficulty',
                'Sensory processing difficulty',
            ];
            $stmt = $conn->prepare('INSERT INTO screening_questions (label, sort_order) VALUES (?, ?)');
            foreach ($defaults as $i => $label) {
                $stmt->bind_param('si', $label, $i);
                $stmt->execute();
            }
            $stmt->close();
        }
    }
    return $conn;
}

/** All screening questions, in display order. */
function get_screening_questions(mysqli $conn): array {
    $res = $conn->query('SELECT id, label FROM screening_questions ORDER BY sort_order ASC, id ASC');
    $out = [];
    while ($r = $res->fetch_assoc()) {
        $out[] = ['id' => (int) $r['id'], 'label' => $r['label']];
    }
    return $out;
}