<?php
    session_start();
    include 'db.php';

    // Retrieve one-time backup notifications
    $backup_success = $_SESSION['backup_success'] ?? null;
    $backup_error = $_SESSION['backup_error'] ?? null;

    unset($_SESSION['backup_success'], $_SESSION['backup_error']);

    // Generate CSRF token
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    //Checks if agent
    if (
        !isset($_SESSION['user_id']) ||
        ($_SESSION['account_type'] ?? '') !== 'agent'
    ) {
        header("Location: index.php");
        exit();
    }
    $user_id = $_SESSION['user_id'];

    // Retrieve one-time profile notifications
    $profile_success = $_SESSION['profile_success'] ?? null;
    $profile_error = $_SESSION['profile_error'] ?? null;

    unset($_SESSION['profile_success'], $_SESSION['profile_error']);

    // Handle Information tab updates
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['update_profile'])
    ) {
        if (
            !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            http_response_code(403);
            exit('Invalid request.');
        }

        $email = trim($_POST['a_email'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $license_num = trim($_POST['license_num'] ?? '');
        $m_properties = trim($_POST['m_properties'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['profile_error'] = 'Please enter a valid email address.';
            header('Location: agent_profile.php#information');
            exit;
        }

        if (strlen($email) > 100 || strlen($area) > 100
            || strlen($license_num) > 50 || strlen($m_properties) > 100
        ) {
            $_SESSION['profile_error'] = 'One or more profile fields are too long.';
            header('Location: agent_profile.php#information');
            exit;
        }

        $duplicate_stmt = $conn->prepare(
            'SELECT agent_id FROM agent WHERE a_email = ? AND agent_id <> ? LIMIT 1'
        );
        $duplicate_stmt->bind_param('si', $email, $user_id);
        $duplicate_stmt->execute();
        $duplicate_stmt->store_result();

        if ($duplicate_stmt->num_rows > 0) {
            $duplicate_stmt->close();
            $_SESSION['profile_error'] = 'That email address is already in use.';
            header('Location: agent_profile.php#information');
            exit;
        }

        $duplicate_stmt->close();

        $update_stmt = $conn->prepare(
            'UPDATE agent
             SET a_email = ?, area = ?, license_num = ?, m_properties = ?
             WHERE agent_id = ?'
        );
        $update_stmt->bind_param(
            'ssssi',
            $email,
            $area,
            $license_num,
            $m_properties,
            $user_id
        );

        if ($update_stmt->execute()) {
            $_SESSION['profile_success'] = 'Profile information updated successfully!';
        } else {
            error_log('Agent profile update failed: ' . $update_stmt->error);
            $_SESSION['profile_error'] = 'Unable to update profile information.';
        }

        $update_stmt->close();
        header('Location: agent_profile.php#information');
        exit;
    }

    //Retrieve Agent Info
    $sql = "SELECT
            agent_id,
            a_first_name,
            a_last_name,
            a_email,
            area,
            license_num,
            m_properties 
        FROM agent 
        WHERE agent_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        die("Agent account not found.");
    }

    //Assigning agent info
    $agent_id = $user['agent_id'] ?? '';
    $firstName = $user['a_first_name'] ?? '';
    $lastName = $user['a_last_name'] ?? '';
    $a_email = $user['a_email'] ?? '';
    $area = $user['area'] ?? '';
    $license_num = $user['license_num'] ?? '';
    $m_properties = $user['m_properties'] ?? '';

    //Combine first and last name
    $fullName = trim($firstName . ' ' . $lastName);

    //Initials
    $initials = strtoupper(
        substr($firstName, 0, 1) .
        substr($lastName, 0, 1)
    );

    //Default if no name
    if (empty($initials)) {
        $initials = 'U';
    }

    // Retrieve saved database backups for the Backup tab
    $backup_dir = __DIR__ . '/admin/backups/';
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

    usort($backups, function ($a, $b) {
        return $b['date'] <=> $a['date'];
    });

    function formatBackupSize($bytes) {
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
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile — Agent</title>
  <link rel="stylesheet" href="css/profile.css">
  <link rel="stylesheet" href="css/app.css">
</head>

<body>
  <!--Navigation Bar-->
  <nav class="navbar">
    <a class="brand" href="agent_dashboard.php">BALAY</a>
    <?php include 'link.php'; ?>
  </nav>

  <main class="container">
    <!--Profile Header-->
    <section class="profile-header">
        <div class="identity">
            <!--Avatar--> 
            <div class="avatar" id="avatarInitials">
                <?php echo htmlspecialchars($initials); ?>
            </div>
            <div>
                <!--Full Name-->
                <h1 id="displayName" style="font-size: 1.5rem; margin-bottom: 0.15rem;">
                    <?php echo htmlspecialchars($fullName); ?>
                </h1>
                <!--Email-->
                <p id="displayEmail" style="color: var(--muted); font-size: 0.9rem;">
                    <?php echo htmlspecialchars($a_email); ?>
                </p>
            </div>
        </div>

      <div class="stats">
        <div class="stat-box">
            <div class="stat-num">Agent ID</div>
            <div class="stat-label"><?php echo htmlspecialchars($agent_id); ?></div>
        </div>
      </div>
    </section>

<!-- PROFILE NAVIGATION TABS -->
<div class="profile-tabs">
    <button type="button"
        class="profile-tab active"
        onclick="openTab('information', this)">
        Information
    </button>

    <button type="button"
        class="profile-tab"
        onclick="openTab('security', this)">
        Security
    </button>

    <button type="button"
        class="profile-tab"
        onclick="openTab('backup', this)">
        Backup
    </button>

</div>

<!-- INFORMATION SECTION -->
<section id="information" class="tab-content active">
    <div class="tab-card">
        <h2>Personal Information</h2>

        <?php if ($profile_success): ?>
            <div class="notification success" id="profileNotification">
                <span class="notification-icon">✓</span>
                <div>
                    <strong>Profile Updated!</strong>
                    <p><?= htmlspecialchars($profile_success) ?></p>
                </div>
                <button type="button" onclick="closeProfileNotification()"
                    class="notification-close">&times;</button>
            </div>
        <?php elseif ($profile_error): ?>
            <div class="notification error" id="profileNotification">
                <span class="notification-icon">✕</span>
                <div>
                    <strong>Update Failed!</strong>
                    <p><?= htmlspecialchars($profile_error) ?></p>
                </div>
                <button type="button" onclick="closeProfileNotification()"
                    class="notification-close">&times;</button>
            </div>
        <?php endif; ?>

        <form method="POST" action="agent_profile.php">
            <input type="hidden" name="update_profile" value="1">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <!--Name-->
            <div class="field">
                <label for="nameInput">Full Name</label>
                <input id="nameInput" 
                    name="a_full_name"
                    type="text"
                    value="<?php echo htmlspecialchars($fullName); ?>"
                    readonly
                    style="opacity: 0.80; cursor: not-allowed;"/>
            </div>
            <!--Email-->
            <div class="field">
                <label for="emailInput">Email Address</label>
                <input id="emailInput"
                    name="a_email"
                    type="email"
                    value="<?php echo htmlspecialchars($a_email); ?>"
                    required />
            </div>
            <!--Area-->
            <div class="field">
                <label for="area">Area</label>
                <input id="area"
                    name="area"
                    type="text"
                    placeholder="Enter designated area"
                    value="<?php echo htmlspecialchars($area); ?>" />
            </div>
            <!--License Number-->
            <div class="field">
                <label for="license_num">License Number</label>
                <input id="license_num"
                    name="license_num"
                    type="text"
                    placeholder="Enter license number"
                    value="<?php echo htmlspecialchars($license_num); ?>" />
            </div>
            <!--Managed Properties-->
            <div class="field">
                <label for="m_properties">Managed Properties</label>
                <input id="m_properties"
                    name="m_properties"
                    type="text"
                    placeholder="Enter properties"
                    value="<?php echo htmlspecialchars($m_properties); ?>" />
            </div>
            <!--Submit-->
            <button type="submit" class="btn-primary">Save Changes</button>
        </form>
    </div>
</section>


<!-- SECURITY SECTION -->
<section id="security" class="tab-content">
    <div class="tab-card">
        <h2>Change Password</h2>
        <form method="POST">
            <!--Current Password-->
            <div class="field">
                <label for="current_password">Current Password</label>
                <input id="current_password"
                    name="current_password"
                    type="password"
                    placeholder="Enter current password" minlength="8"/>
            </div>
            <!--New Password-->
            <div class="field">
                <label for="a_password">New Password</label>
                <input id="a_password" name="a_password" type="password" placeholder="Enter new password" minlength="8"/>
            </div>
            <!--Update Password-->
            <button type="submit" class="btn-primary">Update Password</button>
        </form>
    </div>
</section>

<!-- BACKUP SECTION -->
<section id="backup" class="tab-content">
    <div class="tab-card">
        <h2>Backup and Recovery</h2>

<?php if ($backup_success): ?>
    <div class="notification success" id="backupNotification">
        <span class="notification-icon">✓</span>

        <div>
            <strong>Backup Successful!</strong>
            <p><?= htmlspecialchars($backup_success) ?></p>
        </div>

        <button
            type="button"
            onclick="closeNotification()"
            class="notification-close">
            &times;
        </button>
    </div>

<?php elseif ($backup_error): ?>
    <div class="notification error" id="backupNotification">
        <span class="notification-icon">✕</span>

        <div>
            <strong>Backup Failed!</strong>
            <p><?= htmlspecialchars($backup_error) ?></p>
        </div>

        <button
            type="button"
            onclick="closeNotification()"
            class="notification-close">
            &times;
        </button>
    </div>
<?php endif; ?>

        <!-- CREATE BACKUP -->
        <div class="backup-item">
            <div class="backup-info">
                <h3>Database Backup</h3>
                <p>Create and save a backup of the current database.</p>
            </div>

            <form action="admin/backup.php" method="POST">
                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden"
                    name="redirect_to"
                    value="profile">

                <button type="submit" class="backup-btn">
                    Create Backup
                </button>
            </form>
        </div>

        <!-- BACKUP HISTORY -->
        <div class="backup-history">
            <div class="backup-history-heading">
                <div>
                    <h3>Backup History</h3>
                    <p>View, download, restore, or delete saved backups.</p>
                </div>
                <span class="backup-count"><?= count($backups) ?> Backup(s)</span>
            </div>

            <?php if (!empty($backups)): ?>
                <div class="backup-table-wrap">
                    <table class="backup-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Backup Filename</th>
                                <th>Date Created</th>
                                <th>File Size</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backups as $index => $backup): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars($backup['filename']) ?></td>
                                    <td><?= date('F d, Y h:i A', $backup['date']) ?></td>
                                    <td><?= formatBackupSize($backup['size']) ?></td>
                                    <td>
                                        <div class="backup-actions">
                                            <form action="admin/backup_history.php" method="POST">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="download_backup"
                                                    value="<?= htmlspecialchars($backup['filename']) ?>">
                                                <button type="submit" class="backup-action download">Download</button>
                                            </form>

                                            <form action="admin/backup_history.php"
                                                method="POST"
                                                class="backup-confirm-form"
                                                data-action="restore"
                                                data-title="Restore Database?"
                                                data-message="This will replace your current database data. Are you sure you want to continue?">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="restore_backup"
                                                    value="<?= htmlspecialchars($backup['filename']) ?>">
                                                <button type="submit" class="backup-action restore">Restore</button>
                                            </form>

                                            <form action="admin/backup_history.php"
                                                method="POST"
                                                class="backup-confirm-form"
                                                data-action="delete"
                                                data-title="Delete Backup?"
                                                data-message="Are you sure you want to permanently delete this backup file?">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="delete_backup"
                                                    value="<?= htmlspecialchars($backup['filename']) ?>">
                                                <button type="submit" class="backup-action delete">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="backup-empty">
                    <p>No backup files found.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>
</main>

    <div class="backup-popup-overlay" id="backupConfirmPopup" role="dialog"
        aria-modal="true" aria-labelledby="backupPopupTitle">
        <div class="backup-popup">
            <div class="backup-popup-icon" id="backupPopupIcon">⚠</div>
            <h3 id="backupPopupTitle">Confirm Action</h3>
            <p id="backupPopupMessage">Are you sure you want to continue?</p>
            <div class="backup-popup-actions">
                <button type="button" class="backup-popup-cancel" id="backupPopupCancel">
                    Cancel
                </button>
                <button type="button" class="backup-popup-confirm" id="backupPopupConfirm">
                    Confirm
                </button>
            </div>
        </div>
    </div>

<script>    
        let selectedBackupForm = null;

        const backupPopup = document.getElementById('backupConfirmPopup');
        const backupPopupTitle = document.getElementById('backupPopupTitle');
        const backupPopupMessage = document.getElementById('backupPopupMessage');
        const backupPopupConfirm = document.getElementById('backupPopupConfirm');
        const backupPopupCancel = document.getElementById('backupPopupCancel');

        document.querySelectorAll('.backup-confirm-form').forEach(form => {
            form.addEventListener('submit', function (event) {
                event.preventDefault();

                selectedBackupForm = this;
                backupPopupTitle.textContent = this.dataset.title;
                backupPopupMessage.textContent = this.dataset.message;
                backupPopupConfirm.textContent =
                    this.dataset.action === 'delete' ? 'Delete' : 'Restore';

                backupPopupConfirm.classList.toggle(
                    'danger',
                    this.dataset.action === 'delete'
                );
                backupPopup.classList.add('show');
            });
        });

        function closeBackupPopup() {
            backupPopup.classList.remove('show');
            selectedBackupForm = null;
        }

        backupPopupCancel.addEventListener('click', closeBackupPopup);

        backupPopupConfirm.addEventListener('click', function () {
            if (selectedBackupForm) {
                selectedBackupForm.submit();
            }
        });

        backupPopup.addEventListener('click', function (event) {
            if (event.target === backupPopup) {
                closeBackupPopup();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && backupPopup.classList.contains('show')) {
                closeBackupPopup();
            }
        });

    function openTab(tabName, button) {
        const targetSection = document.getElementById(tabName);

        if (!targetSection || !button) {
            return;
        }

        document.querySelectorAll('.tab-content').forEach(section => {
            section.classList.remove('active');
        });

        document.querySelectorAll('.profile-tab').forEach(tab => {
            tab.classList.remove('active');
        });

        targetSection.classList.add('active');
        button.classList.add('active');
    }
    // Automatically open Backup tab when redirected after backup
    document.addEventListener('DOMContentLoaded', function () {

        if (window.location.hash === '#backup') {

            const backupButton = document.querySelector(
                '.profile-tab[onclick*="backup"]'
            );

            if (backupButton) {
                openTab('backup', backupButton);
            }
        }

        if (window.location.hash === '#information') {
            const informationButton = document.querySelector(
                '.profile-tab[onclick*="information"]'
            );

            if (informationButton) {
                openTab('information', informationButton);
            }
        }

    });

    function closeProfileNotification() {
        const notification = document.getElementById('profileNotification');

        if (notification) {
            notification.remove();
        }
    }

    // Close backup notification
    function closeNotification() {
        const notification = document.getElementById('backupNotification');

        if (notification) {
            notification.remove();
        }
    }
</script>
</body>
</html>