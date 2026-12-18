<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once '../db.php';

// // Administrator access
// $is_admin = isset($_SESSION['user_id']) &&
//             ($_SESSION['account_type'] ?? '') === 'admin';
// if (!$is_admin) {
//     header('Location: ../login.php');
//     exit;
// }

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$backup_dir = __DIR__ . '/backups/';

function isValidBackupFilename($filename) {
    return is_string($filename) &&
        preg_match(
            '/\Abalay_backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}_[a-f0-9]{8}\.sql\z/',
            $filename
        );
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('Invalid request.');
    }

    
    // DOWNLOAD BACKUP
    if (isset($_POST['download_backup'])) {

        $filename = $_POST['download_backup'];

        // Validate filename
        if (!isValidBackupFilename($filename)) {
            http_response_code(400);
            exit('Invalid backup filename.');
        }

        $filepath = $backup_dir . $filename;

        // Check file
        if (!is_file($filepath) || !is_readable($filepath)) {
            http_response_code(404);
            exit('Backup file not found.');
        }

        // Prevent output corruption
        if (ob_get_level()) {
            ob_end_clean();
        }

        // Download headers
        header('Content-Description: File Transfer');
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: public');

        readfile($filepath);
        exit;
    }


    // DELETE BACKUP
    if (isset($_POST['delete_backup'])) {

        $filename = $_POST['delete_backup'];

        if (!isValidBackupFilename($filename)) {
            http_response_code(400);
            exit('Invalid backup filename.');
        }

        $filepath = $backup_dir . $filename;

        if (!is_file($filepath)) {
            $_SESSION['backup_error'] = 'Backup file not found.';
        } elseif (unlink($filepath)) {
            $_SESSION['backup_success'] = 'Backup successfully deleted.';
        } else {
            $_SESSION['backup_error'] = 'Unable to delete backup.';
        }

        header('Location: ../agent_profile.php#backup');
        exit;
    }

    // RESTORE BACKUP
    if (isset($_POST['restore_backup'])) {

        $filename = $_POST['restore_backup'];

        // Validate filename
        if (!isValidBackupFilename($filename)) {
            http_response_code(400);
            exit('Invalid backup filename.');
        }

        $filepath = $backup_dir . $filename;

        // Check backup file
        if (!is_file($filepath) || !is_readable($filepath)) {
            $_SESSION['backup_error'] = 'Backup file not found.';
            header('Location: ../agent_profile.php#backup');
            exit;
        }

        // Check file size (100 MB limit)
        if (filesize($filepath) > 100 * 1024 * 1024) {
            $_SESSION['backup_error'] = 'Backup file exceeds the 100 MB limit.';
            header('Location: ../agent_profile.php#backup');
            exit;
        }

        // Read backup file
        $sql = file_get_contents($filepath);

        if ($sql === false || trim($sql) === '') {
            $_SESSION['backup_error'] = 'Unable to read backup file.';
            header('Location: ../agent_profile.php#backup');
            exit;
        }

        // Execute SQL restoration
        if (!$conn->multi_query($sql)) {

            error_log('Backup restoration failed: ' . $conn->error);

            $_SESSION['backup_error'] = 'Database restoration failed.';

            header('Location: ../agent_profile.php#backup');
            exit;
        }

        // Process all SQL statements
        $restore_failed = false;

        do {

            $result = $conn->store_result();

            if ($result instanceof mysqli_result) {
                $result->free();
            }

            if (!$conn->more_results()) {
                break;
            }

            if (!$conn->next_result()) {
                $restore_failed = true;
                error_log('Backup restoration failed: ' . $conn->error);
                break;
            }

        } while (true);

        // Check restoration result
        if ($restore_failed || $conn->errno) {

            $_SESSION['backup_error'] = 'Database restoration failed. Check the server error log.';

        } else {

            $_SESSION['backup_success'] =
                'Database successfully restored from the selected backup!';
        }

        header('Location: ../agent_profile.php#backup');
        exit;
    }

    // Invalid POST action
    http_response_code(400);
    exit('Invalid action.');
}

// RETRIEVE BACKUP FILES
$backups = [];

if (is_dir($backup_dir)) {

    foreach (glob($backup_dir . 'balay_backup_*.sql') ?: [] as $filepath) {

        if (!is_file($filepath)) {
            continue;
        }

        $backups[] = [
            'filename' => basename($filepath),
            'date' => filemtime($filepath),
            'size' => filesize($filepath)
        ];
    }
}

// Sort newest backup first
usort($backups, function ($a, $b) {
    return $b['date'] <=> $a['date'];
});

// Format file size
function formatSize($bytes) {

    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }

    return $bytes . ' bytes';
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Backup History</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .main-container {
            padding: 35px;
        }

        .backup-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .backup-table th {
            background: #f1f4f8;
            padding: 15px;
            white-space: nowrap;
        }

        .backup-table td {
            padding: 15px;
            vertical-align: middle;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 7px;
        }

        .empty-state {
            padding: 50px;
            text-align: center;
            color: #777;
        }

        @media(max-width: 768px) {
            .main-container {
                padding: 15px;
            }
        }

        /* POPUP NOTIFICATION */
        .popup-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            justify-content: center;
            align-items: center;
            z-index: 9999;
            padding: 20px;
        }

        .popup-overlay.show {
            display: flex;
        }

        .popup-box {
            background: #fffdf8;
            width: 100%;
            max-width: 420px;
            padding: 30px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            animation: popupFade 0.2s ease;
        }

        .popup-icon {
            font-size: 45px;
            margin-bottom: 12px;
        }

        .popup-box h3 {
            color: #3e352b;
            margin-bottom: 10px;
        }

        .popup-box p {
            color: #887b6c;
            font-size: 14px;
            margin-bottom: 22px;
        }

        .popup-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .popup-actions button {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
        }

        .popup-cancel {
            background: #eee5d7;
            color: #6f5a42;
        }

        .popup-confirm {
            background: #8b7355;
            color: white;
        }

        .popup-confirm:hover {
            background: #6f5a42;
        }

        .popup-confirm.danger {
            background: #b94a48;
        }

        .popup-confirm.danger:hover {
            background: #963b39;
        }

        @keyframes popupFade {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* NOTIFICATION */
        .toast-notification {
            position: fixed;
            top: 25px;
            right: 25px;
            min-width: 300px;
            max-width: calc(100% - 40px);
            padding: 16px 20px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 10000;
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
            animation: popupFade 0.3s ease;
        }

        .toast-notification.success {
            background: #e5f3e8;
            border: 1px solid #b7d9bd;
            color: #286638;
        }

        .toast-notification.error {
            background: #fce8e6;
            border: 1px solid #efb5b0;
            color: #a83232;
        }

        .toast-icon {
            font-size: 22px;
            font-weight: bold;
        }

        .toast-notification button {
            margin-left: auto;
            border: none;
            background: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
        }

        @media(max-width: 480px) {
            .toast-notification {
                left: 20px;
                right: 20px;
                min-width: auto;
            }
        }
    </style>
</head>

<body>

<div class="container-fluid main-container">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h2 class="fw-bold">Database Backup History</h2>
            <p class="text-muted">
                View and manage your database backups.
            </p>
        </div>

    <form action="backup.php" method="POST">
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="redirect_to" value="history">

        <button type="submit" class="btn btn-primary">
            + Create New Backup
        </button>
    </form>

    </div>

    <div class="backup-card">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <h5 class="fw-bold mb-0">Available Backups</h5>

            <span class="badge bg-primary">
                <?= count($backups) ?> Backup(s)
            </span>

        </div>

        <?php if (!empty($backups)): ?>

        <div class="table-responsive">

            <table class="table table-hover backup-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Backup Filename</th>
                        <th>Date Created / Modified</th>
                        <th>File Size</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($backups as $index => $backup): ?>

                    <tr>

                        <td><?= $index + 1 ?></td>

                        <td>
                            📁 <?= htmlspecialchars($backup['filename']) ?>
                        </td>

                        <td>
                            <?= date('F d, Y h:i A', $backup['date']) ?>
                        </td>

                        <td>
                            <?= formatSize($backup['size']) ?>
                        </td>

                        <td>            
                            <div class="action-buttons">

                                <!-- DOWNLOAD BUTTON -->
                                <form method="POST">

                                    <input type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden"
                                        name="download_backup"
                                        value="<?= htmlspecialchars($backup['filename']) ?>">

                                    <button type="submit" class="btn btn-primary btn-sm">
                                        ⬇ Download
                                    </button>

                                </form>

                                <!-- RESTORE BUTTON -->
                                <form method="POST" class="confirm-action"
                                    data-title="Restore Database?"
                                    data-message="This will replace your current database data. Are you sure you want to continue?"
                                    data-confirm="Restore"
                                    data-type="restore">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="restore_backup"
                                        value="<?= htmlspecialchars($backup['filename']) ?>">

                                    <button type="submit" class="btn btn-success btn-sm">
                                        ↻ Restore
                                    </button>
                                </form>

                                <!-- DELETE BUTTON -->
                                <form method="POST" class="confirm-action"
                                    data-title="Delete Backup?"
                                    data-message="Are you sure you want to permanently delete this backup file?"
                                    data-confirm="Delete"
                                    data-type="delete">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="delete_backup"
                                        value="<?= htmlspecialchars($backup['filename']) ?>">

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        🗑 Delete
                                    </button>
                                </form>

                            </div>


                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <?php else: ?>

            <div class="empty-state">
                <div style="font-size:50px;">📂</div>
                <h5>No Backup Files Found</h5>
                <p>You haven't created any database backups yet.</p>

            <form action="backup.php" method="POST">
                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden"
                    name="redirect_to"
                    value="history">

                <button type="submit" class="btn btn-primary">
                    Create Your First Backup
                </button>
            </form>
            </div>

        <?php endif; ?>

    </div>

    <div class="mt-4">
        <a href="../agent_profile.php#backup" class="btn btn-secondary">
            ← Back
        </a>
    </div>

</div>
    <!-- CONFIRMATION POPUP -->
    <div class="popup-overlay" id="confirmPopup">
        <div class="popup-box">

            <div class="popup-icon" id="popupIcon">⚠️</div>

            <h3 id="popupTitle">Confirm Action</h3>

            <p id="popupMessage">
                Are you sure you want to continue?
            </p>

            <div class="popup-actions">
                <button type="button"
                    class="popup-cancel"
                    onclick="closePopup()">
                    Cancel
                </button>

                <button type="button"
                    class="popup-confirm"
                    id="confirmButton">
                    Confirm
                </button>
            </div>

        </div>
    </div>

    <?php
        $backup_success = $_SESSION['backup_success'] ?? null;
        $backup_error = $_SESSION['backup_error'] ?? null;

        unset($_SESSION['backup_success'], $_SESSION['backup_error']);
    ?>

    <?php if ($backup_success): ?>
    <div class="toast-notification success" id="toastNotification">
        <span class="toast-icon">✓</span>

        <span><?= htmlspecialchars($backup_success) ?></span>

        <button type="button" onclick="closeToast()">
            &times;
        </button>
    </div>

    <?php elseif ($backup_error): ?>
    <div class="toast-notification error" id="toastNotification">
        <span class="toast-icon">✕</span>

        <span><?= htmlspecialchars($backup_error) ?></span>

        <button type="button" onclick="closeToast()">
            &times;
        </button>
    </div>
    <?php endif; ?>

<script>
    let selectedForm = null;

    const confirmPopup = document.getElementById('confirmPopup');
    const confirmButton = document.getElementById('confirmButton');

    // CONFIRMATION POPUP
    document.querySelectorAll('.confirm-action').forEach(form => {

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            selectedForm = this;

            const type = this.dataset.type;

            document.getElementById('popupTitle').textContent =
                this.dataset.title;

            document.getElementById('popupMessage').textContent =
                this.dataset.message;

            confirmButton.textContent = this.dataset.confirm;

            document.getElementById('popupIcon').textContent =
                type === 'restore' ? '🔄' : '🗑️';

            confirmButton.classList.toggle(
                'danger',
                type === 'delete'
            );

            confirmPopup.classList.add('show');
        });

    });

    // CONFIRM ACTION
    confirmButton.addEventListener('click', function () {

        if (!selectedForm) return;

        selectedForm.submit();

    });

    // CLOSE POPUP
    function closePopup() {
        confirmPopup.classList.remove('show');
        selectedForm = null;
    }

    // CLOSE WHEN CLICKING OUTSIDE
    confirmPopup.addEventListener('click', function (event) {

        if (event.target === confirmPopup) {
            closePopup();
        }

    });

    // CLOSE NOTIFICATION
    function closeToast() {

        const toast = document.getElementById('toastNotification');

        if (toast) {
            toast.remove();
        }

    }

    // AUTOMATICALLY CLOSE NOTIFICATION
    const toast = document.getElementById('toastNotification');

    if (toast) {
        setTimeout(closeToast, 4000);
    }
</script>
</body>
</html>

