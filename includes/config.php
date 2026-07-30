<?php
/**
 * The Gifted Academy — site configuration
 * Edit the values below to match your school.
 */

define('SITE_NAME', 'The Gifted Academy');
define('SITE_TAGLINE', "A Special Education School Nurturing Every Child's Potential");

// Where enrollment submissions are stored (SQLite file, created automatically)
define('DB_PATH', __DIR__ . '/../data/enrollment.sqlite');

// Change this before going live. Used to view submissions at admin.php
// Default password is "admin123" — CHANGE IT.
define('ADMIN_PASSWORD_HASH', password_hash('admin123', PASSWORD_DEFAULT));

// Timezone for timestamps on submissions
date_default_timezone_set('Asia/Manila');
