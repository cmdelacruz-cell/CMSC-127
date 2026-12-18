
<?php
session_start();
require_once '../db.php';

// Allow agents only
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['account_type'] ?? '') !== 'agent'
) {
    http_response_code(403);
    exit('Access denied.');
}

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Invalid request method.');
}

// Validate CSRF token
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Invalid request.');
}

$redirect = $_POST['redirect_to'] ?? 'profile';

if (!in_array($redirect, ['profile', 'history'], true)) {
    $redirect = 'profile';
}

$redirect_url = ($redirect === 'history')
    ? 'backup_history.php'
    : '../agent_profile.php#backup';

// Backup directory
$backup_dir = __DIR__ . '/backups/';

// Create directory if necessary
if (!is_dir($backup_dir)) {
    if (!mkdir($backup_dir, 0750, true) && !is_dir($backup_dir)) {
        $_SESSION['backup_error'] = 'Unable to create backup directory.';
        header('Location: ' . $redirect_url);        
        exit;
    }
}

if (!is_writable($backup_dir)) {
    $_SESSION['backup_error'] = 'Backup directory is not writable.';
    header('Location: ' . $redirect_url);        
    exit;
}

// Generate unique backup filename
$filename = 'balay_backup_' . date('Y-m-d_H-i-s') . '_' .
            bin2hex(random_bytes(4)) . '.sql';

$filepath = $backup_dir . $filename;

try {

    $backup = "-- BALAY DATABASE BACKUP\n";
    $backup .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $backup .= "SET FOREIGN_KEY_CHECKS=0;\n";
    $backup .= "SET NAMES utf8mb4;\n\n";

    // Retrieve database tables
    $tables = $conn->query(
        "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"
    );

    if (!$tables) {
        throw new Exception('Unable to retrieve database tables.');
    }

    while ($table = $tables->fetch_row()) {

        $table_name = $table[0];
        $escaped_table = str_replace('`', '``', $table_name);

        // Export table structure
        $create = $conn->query(
            "SHOW CREATE TABLE `$escaped_table`"
        );

        if (!$create) {
            throw new Exception('Unable to retrieve table structure.');
        }

        $create_row = $create->fetch_assoc();
        $create->free();

        $backup .= "-- Table: $table_name\n";
        $backup .= "DROP TABLE IF EXISTS `$escaped_table`;\n";
        $backup .= $create_row['Create Table'] . ";\n\n";

        // Export table records
        $records = $conn->query(
            "SELECT * FROM `$escaped_table`"
        );

        if (!$records) {
            throw new Exception('Unable to retrieve table records.');
        }

        while ($row = $records->fetch_assoc()) {

            $columns = array_map(
                fn($column) => '`' .
                    str_replace('`', '``', $column) . '`',
                array_keys($row)
            );

            $values = [];

            foreach ($row as $value) {
                $values[] = $value === null
                    ? 'NULL'
                    : "'" . $conn->real_escape_string($value) . "'";
            }

            $backup .= "INSERT INTO `$escaped_table` (";
            $backup .= implode(', ', $columns);
            $backup .= ") VALUES (";
            $backup .= implode(', ', $values);
            $backup .= ");\n";
        }

        $records->free();
        $backup .= "\n";
    }

    $tables->free();

    $backup .= "SET FOREIGN_KEY_CHECKS=1;\n";

    // Save backup to server
    if (file_put_contents($filepath, $backup, LOCK_EX) === false) {
        throw new Exception('Failed to save database backup.');
    }

    $_SESSION['backup_success'] =
        'Database backup successfully created and saved!';

    } catch (Throwable $e) {

        // Remove incomplete backup
        if (file_exists($filepath)) {
            unlink($filepath);
        }

        error_log('Backup creation failed: ' . $e->getMessage());

        $_SESSION['backup_error'] =
            'Database backup failed. Check the server error log.';
    }

    // Redirect to the correct page
    header('Location: ' . $redirect_url);
    exit;
?>
