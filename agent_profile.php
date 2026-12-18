<?php
    session_start();
    include 'db.php';

    //Checks if agent
    if (!isset($_SESSION['user_id']) ||
        $_SESSION['account_type'] !== 'agent') {
        header("Location: index.php");
        exit();
    }
    $user_id = $_SESSION['user_id'];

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
?>

<!DOCTYPE html>
<html lang="en">
    
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile — Agent</title>
  <link rel="stylesheet" href="profile.css">
</head>

<body>
  <!--Navigation Bar-->
  <nav class="navbar">
    <a class="brand" href="index.php">BALAY</a>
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
        <form method="POST">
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
        <!-- CREATE BACKUP -->
        <div class="backup-item">
            <div class="backup-info">
                <h3>Database Backup</h3>
                <p>Export and download the current database backup file.</p>
        </div>
            <a href="admin/backup.php" class="backup-btn">Create Backup</a>
        </div>
        <!-- VIEW BACKUPS -->
        <div class="backup-item">
            <div class="backup-info">
                <h3>Backup History</h3>
                <p>View previously created database backup files.</p>
            </div>
            <a href="admin/backup.php" class="backup-btn secondary">View Backups</a>
        </div>
        <!-- RESTORE DATABASE-->
        <div class="backup-item">
            <div class="backup-info">
                <h3>Database Recovery</h3>
                <p>Restore your database from a previously saved backup file.</p>
            </div>
            <a href="admin/backup.php" class="backup-btn secondary">Restore Database</a>
        </div>
    </div>
</section>
</main>

<script>    
    function openTab(tabName, button) {
        // Hide all tab sections
        const sections = document.querySelectorAll('.tab-content');
        sections.forEach(section => {
            section.classList.remove('active');
        });
        // Remove active button styling
        const buttons = document.querySelectorAll('.profile-tab');
        buttons.forEach(btn => {
            btn.classList.remove('active');
        });
        // Display selected tab
        document.getElementById(tabName).classList.add('active');
        // Highlight selected tab
        button.classList.add('active');
    }
</script>
</body>
</html>