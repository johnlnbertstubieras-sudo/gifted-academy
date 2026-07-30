<?php
// diag.php — temporary diagnostic file. Delete once things work.

error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: text/plain');

echo "1) PHP is executing. Version: " . PHP_VERSION . "\n\n";

echo "2) mysqli extension loaded? ";
echo extension_loaded('mysqli') ? "YES\n\n" : "NO -- this is the problem, enable it in php.ini\n\n";

if (!extension_loaded('mysqli')) {
    exit;
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gifted_academy';

echo "3) Attempting connection to MySQL ({$db_host}) as {$db_user}...\n";

$conn = @new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    echo "   FAILED: " . $conn->connect_error . "\n";
    echo "   -> Check: is MySQL running in XAMPP Control Panel? Is the port default (3306)?\n";
    exit;
}
echo "   OK, connected to MySQL server.\n\n";

echo "4) Creating/selecting database '{$db_name}'...\n";
if (!$conn->query("CREATE DATABASE IF NOT EXISTS `{$db_name}`")) {
    echo "   FAILED: " . $conn->error . "\n";
    exit;
}
$conn->select_db($db_name);
echo "   OK.\n\n";

echo "5) Creating table 'screenings' if missing...\n";
$sql = "CREATE TABLE IF NOT EXISTS screenings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_name VARCHAR(255) NOT NULL,
    age TINYINT UNSIGNED NOT NULL,
    disabilities TEXT,
    total_score TINYINT UNSIGNED NOT NULL,
    severity_level VARCHAR(20) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
if (!$conn->query($sql)) {
    echo "   FAILED: " . $conn->error . "\n";
    exit;
}
echo "   OK.\n\n";

echo "6) Inserting a test row...\n";
$stmt = $conn->prepare(
    "INSERT INTO screenings (child_name, age, disabilities, total_score, severity_level)
     VALUES (?, ?, ?, ?, ?)"
);
$name = 'DIAG TEST';
$age = 5;
$dis = 'Test';
$score = 3;
$level = 'Mild';
$stmt->bind_param('sisss', $name, $age, $dis, $score, $level);

if (!$stmt->execute()) {
    echo "   FAILED: " . $stmt->error . "\n";
    exit;
}
echo "   OK, inserted row with id " . $conn->insert_id . "\n\n";

echo "7) Reading it back...\n";
$result = $conn->query("SELECT * FROM screenings WHERE id = " . $conn->insert_id);
$row = $result->fetch_assoc();
print_r($row);

echo "\nALL CHECKS PASSED. The database layer works fine.\n";
echo "If screening.php still doesn't save, the issue is specific to that file (form fields, validation, or the file location) — not the database connection.\n";