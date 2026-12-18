<?php
session_start();
include 'db.php';

if (
    !isset($_SESSION['user_id'])
    || ($_SESSION['account_type'] ?? '') !== 'client'
) {
    header('Location: index.php');
    exit();
}

$user_id = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$profile_success = $_SESSION['profile_success'] ?? null;
$profile_error = $_SESSION['profile_error'] ?? null;

unset($_SESSION['profile_success'], $_SESSION['profile_error']);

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

    $email = trim(strtolower($_POST['c_email'] ?? ''));
    $contact_number = trim($_POST['c_contact_num'] ?? '');
    $client_type = trim($_POST['client_type'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['profile_error'] = 'Please enter a valid email address.';
        header('Location: client_profile.php#information');
        exit;
    }

    if (strlen($email) > 100 || strlen($contact_number) > 20
        || strlen($client_type) > 30
    ) {
        $_SESSION['profile_error'] = 'One or more profile fields are too long.';
        header('Location: client_profile.php#information');
        exit;
    }

    $allowed_client_types = ['Exclusive', 'Non-Exclusive', 'exclusive', 'non-exclusive'];
    if (!in_array($client_type, $allowed_client_types, true)) {
        $_SESSION['profile_error'] = 'Please select a valid client type.';
        header('Location: client_profile.php#information');
        exit;
    }

    $duplicate_stmt = $conn->prepare(
        'SELECT client_id
         FROM client
         WHERE LOWER(c_email) = LOWER(?) AND client_id <> ?
         LIMIT 1'
    );
    $duplicate_stmt->bind_param('si', $email, $user_id);
    $duplicate_stmt->execute();
    $duplicate_stmt->store_result();

    if ($duplicate_stmt->num_rows > 0) {
        $duplicate_stmt->close();
        $_SESSION['profile_error'] = 'That email address is already in use.';
        header('Location: client_profile.php#information');
        exit;
    }
    $duplicate_stmt->close();

    $update_stmt = $conn->prepare(
        'UPDATE client
         SET c_email = ?, c_contact_num = ?, client_type = ?
         WHERE client_id = ?'
    );
    $update_stmt->bind_param(
        'sssi',
        $email,
        $contact_number,
        $client_type,
        $user_id
    );

    if ($update_stmt->execute()) {
        $_SESSION['profile_success'] = 'Profile information updated successfully!';
    } else {
        error_log('Client profile update failed: ' . $update_stmt->error);
        $_SESSION['profile_error'] = 'Unable to update profile information.';
    }

    $update_stmt->close();
    header('Location: client_profile.php#information');
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['update_password'])
) {
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['c_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($new_password) < 8) {
        $_SESSION['profile_error'] = 'The new password must be at least 8 characters.';
        header('Location: client_profile.php#security');
        exit;
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['profile_error'] = 'New password and confirmation do not match.';
        header('Location: client_profile.php#security');
        exit;
    }

    $password_stmt = $conn->prepare(
        'SELECT c_password
         FROM client
         WHERE client_id = ?
         LIMIT 1'
    );
    $password_stmt->bind_param('i', $user_id);
    $password_stmt->execute();
    $password_row = $password_stmt->get_result()->fetch_assoc();
    $password_stmt->close();

    if (!$password_row) {
        $_SESSION['profile_error'] = 'Client account not found.';
        header('Location: client_profile.php#security');
        exit;
    }

    $stored_password = $password_row['c_password'];
    $password_matches = password_verify($current_password, $stored_password);

    if (
        !$password_matches
        && $stored_password !== ''
        && hash_equals($stored_password, $current_password)
    ) {
        $password_matches = true;
    }

    if (!$password_matches) {
        $_SESSION['profile_error'] = 'The current password is incorrect.';
        header('Location: client_profile.php#security');
        exit;
    }

    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $update_password_stmt = $conn->prepare(
        'UPDATE client
         SET c_password = ?
         WHERE client_id = ?'
    );
    $update_password_stmt->bind_param('si', $new_hash, $user_id);

    if ($update_password_stmt->execute()) {
        $_SESSION['profile_success'] = 'Password updated successfully!';
    } else {
        error_log('Client password update failed: ' . $update_password_stmt->error);
        $_SESSION['profile_error'] = 'Unable to update password.';
    }

    $update_password_stmt->close();
    header('Location: client_profile.php#security');
    exit;
}

$stmt = $conn->prepare(
    'SELECT client_id, c_first_name, c_last_name, c_email,
            c_contact_num, client_type, agent_id
     FROM client
     WHERE client_id = ?
     LIMIT 1'
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die('Client account not found.');
}

$client_id = $user['client_id'] ?? '';
$firstName = $user['c_first_name'] ?? '';
$lastName = $user['c_last_name'] ?? '';
$c_email = $user['c_email'] ?? '';
$c_contact_num = $user['c_contact_num'] ?? '';
$client_type = $user['client_type'] ?? '';
$agent_id = $user['agent_id'] ?? '';

$fullName = trim($firstName . ' ' . $lastName);
$initials = strtoupper(
    substr($firstName, 0, 1) .
    substr($lastName, 0, 1)
);

if (empty($initials)) {
    $initials = 'U';
}

if (strtolower($client_type) === 'exclusive') {
    $client_type_value = 'exclusive';
} elseif (strtolower(str_replace('-', '', $client_type)) === 'nonexclusive') {
    $client_type_value = 'non-exclusive';
} else {
    $client_type_value = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Client</title>
    <link rel="stylesheet" href="profile.css">
    <link rel="stylesheet" href="app.css?v=20261218-1">
</head>
<body>
    <nav class="navbar">
        <a class="brand" href="client_dashboard.php">BALAY</a>
        <?php include 'link.php'; ?>
    </nav>

    <main class="container">
        <section class="profile-header">
            <div class="identity">
                <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                <div>
                    <h1 style="font-size: 1.5rem; margin-bottom: 0.15rem;">
                        <?= htmlspecialchars($fullName) ?>
                    </h1>
                    <p style="color: var(--muted); font-size: 0.9rem;">
                        <?= htmlspecialchars($c_email) ?>
                    </p>
                </div>
            </div>

            <div class="stats">
                <div class="stat-box">
                    <div class="stat-num">Client ID</div>
                    <div class="stat-label"><?= htmlspecialchars($client_id) ?></div>
                </div>
            </div>
        </section>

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

        </div>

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
                        <button type="button"
                            onclick="closeProfileNotification()"
                            class="notification-close">&times;</button>
                    </div>
                <?php elseif ($profile_error): ?>
                    <div class="notification error" id="profileNotification">
                        <span class="notification-icon">✕</span>
                        <div>
                            <strong>Update Failed!</strong>
                            <p><?= htmlspecialchars($profile_error) ?></p>
                        </div>
                        <button type="button"
                            onclick="closeProfileNotification()"
                            class="notification-close">&times;</button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="client_profile.php">
                    <input type="hidden" name="update_profile" value="1">
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <div class="field">
                        <label for="nameInput">Full Name</label>
                        <input id="nameInput"
                            type="text"
                            value="<?= htmlspecialchars($fullName) ?>"
                            readonly
                            style="opacity: 0.80; cursor: not-allowed;">
                    </div>

                    <div class="field">
                        <label for="emailInput">Email Address</label>
                        <input id="emailInput"
                            name="c_email"
                            type="email"
                            value="<?= htmlspecialchars($c_email) ?>"
                            required>
                    </div>

                    <div class="field">
                        <label for="contactNumber">Contact Number</label>
                        <input id="contactNumber"
                            name="c_contact_num"
                            type="tel"
                            value="<?= htmlspecialchars($c_contact_num) ?>">
                    </div>

                    <div class="field">
                        <label for="clientType">Client Type</label>
                        <select id="clientType" name="client_type" required>
                            <option value="">Select client type</option>
                            <option value="exclusive"
                                <?= $client_type_value === 'exclusive' ? 'selected' : '' ?>>
                                Exclusive
                            </option>
                            <option value="non-exclusive"
                                <?= $client_type_value === 'non-exclusive' ? 'selected' : '' ?>>
                                Non-Exclusive
                            </option>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary">Save Changes</button>
                </form>
            </div>
        </section>

        <section id="security" class="tab-content">
            <div class="tab-card">
                <h2>Change Password</h2>

                <?php if ($profile_success): ?>
                    <div class="notification success" id="profileNotification">
                        <span class="notification-icon">✓</span>
                        <div>
                            <strong>Password Updated!</strong>
                            <p><?= htmlspecialchars($profile_success) ?></p>
                        </div>
                        <button type="button"
                            onclick="closeProfileNotification()"
                            class="notification-close">&times;</button>
                    </div>
                <?php elseif ($profile_error): ?>
                    <div class="notification error" id="profileNotification">
                        <span class="notification-icon">✕</span>
                        <div>
                            <strong>Update Failed!</strong>
                            <p><?= htmlspecialchars($profile_error) ?></p>
                        </div>
                        <button type="button"
                            onclick="closeProfileNotification()"
                            class="notification-close">&times;</button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="client_profile.php">
                    <input type="hidden" name="update_password" value="1">
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <div class="field">
                        <label for="currentPassword">Current Password</label>
                        <input id="currentPassword"
                            name="current_password"
                            type="password"
                            minlength="8"
                            required>
                    </div>
                    <div class="field">
                        <label for="newPassword">New Password</label>
                        <input id="newPassword"
                            name="c_password"
                            type="password"
                            minlength="8"
                            required>
                    </div>
                    <div class="field">
                        <label for="confirmPassword">Confirm New Password</label>
                        <input id="confirmPassword"
                            name="confirm_password"
                            type="password"
                            minlength="8"
                            required>
                    </div>
                    <button type="submit" class="btn-primary">
                        Update Password
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script>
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
            window.history.replaceState(null, '', '#' + tabName);
        }

        function closeProfileNotification() {
            const notification = document.getElementById('profileNotification');
            if (notification) {
                notification.remove();
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const tabName = window.location.hash.substring(1);
            const tabButton = document.querySelector(
                `.profile-tab[onclick*="${tabName}"]`
            );

            if (tabName && tabButton) {
                openTab(tabName, tabButton);
            }
        });
    </script>
</body>
</html>
