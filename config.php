<?php
/**
 * Minimal placeholder config so student_dashboard.php / student_calendar.php /
 * student_profile.php don't fatal on `require`. Session handling is done in
 * each page itself (session_start() runs before this file is included), so
 * this file must NOT call session_start() again.
 *
 * TODO: once your real students/enrollments/subjects tables exist, connect
 * $pdo here, e.g.:
 *
 * $pdo = new PDO('mysql:host=localhost;dbname=gifted_academy;charset=utf8mb4', 'root', '', [
 *     PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
 *     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
 * ]);
 */

$pdo = null;

if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'The Gifted Academy');
}
if (!defined('SITE_TAGLINE')) {
    define('SITE_TAGLINE', "A Special Education School Nurturing Every Child's Potential");
}