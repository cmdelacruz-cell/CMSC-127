<?php
    session_start();
    include 'db.php';

    if (!isset($_SESSION['user_id']) ||
        $_SESSION['account_type'] !== 'agent') {

        header("Location: index.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];

    $sql = "SELECT agent_id, a_first_name, a_last_name, a_email, area, license_num, m_properties, a_password FROM agent WHERE agent_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    if (!$user) {
        die("Agent account not found.");
    }

    //Agent's Info
    $agent_id = $user['agent_id'] ?? '';
    $firstName = $user['a_first_name'] ?? '';
    $lastName = $user['a_last_name'] ?? '';
    $a_email = $user['a_email'] ?? '';
    $area = $user['area'] ?? '';
    $license_num = $user['license_num'] ?? '';
    $m_properties = $user['m_properties'] ?? '';
    $a_password = $user['a_password'] ?? '';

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
  
  <style>
    :root {
      --bg: #0c0a0d;
      --surface: #151118;
      --surface-2: #1d1722;
      --border: rgba(255, 255, 255, 0.1);
      --text: #f9fafb;
      --muted: #9ca3af;
      --accent: #be123c;
      --accent-hover: #e11d48;
      --accent-soft: rgba(190, 18, 60, 0.16);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Geneva', -apple-system, Verdana, Geneva, Tahoma, sans-serif;
      background: radial-gradient(circle at 50% 0%, #24111a 0%, var(--bg) 55%);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.5;
    }

    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 2rem;
      border-bottom: 1px solid var(--border);
      background: rgba(12, 10, 13, 0.85);
      backdrop-filter: blur(10px);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      font-weight: 700;
      font-size: 1.1rem;
      text-decoration: none;
      color: var(--text);
    }

    .brand-badge {
      width: 28px;
      height: 28px;
      border-radius: 7px;
      background: var(--accent);
      display: grid;
      place-items: center;
      font-weight: 800;
    }

    .nav-links {
      display: flex;
      gap: 1.5rem;
      list-style: none;
      font-size: 0.92rem;
    }

    .nav-links a {
      color: var(--muted);
      text-decoration: none;
    }

    .nav-links a.active,
    .nav-links a:hover {
      color: var(--text);
    }

    .container {
      max-width: 1040px;
      margin: 2.5rem auto;
      padding: 0 1.5rem;
    }

    .profile-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1.25rem;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
    }

    .identity {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .avatar {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      background: var(--accent-soft);
      border: 1px solid rgba(225, 29, 72, 0.45);
      color: #fda4af;
      display: grid;
      place-items: center;
      font-weight: 700;
      font-size: 1.25rem;
    }

    .stats {
      display: flex;
      gap: 1rem;
    }

    .stat-box {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 0.75rem 1.1rem;
      text-align: center;
      min-width: 105px;
    }

    .stat-num {
      font-size: 1.25rem;
      font-weight: 700;
    }

    .stat-label {
      font-size: 0.78rem;
      color: var(--muted);
    }

    .grid {
      display: grid;
      grid-template-columns: 1.2fr 1fr;
      gap: 1.5rem;
    }

    @media (max-width: 820px) {
      .grid { grid-template-columns: 1fr; }
    }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 1.5rem;
    }

    .card h2 {
      font-size: 1.15rem;
      margin-bottom: 1rem;
    }

    .field {
      margin-bottom: 1rem;
    }

    label {
      display: block;
      font-size: 0.85rem;
      color: var(--muted);
      margin-bottom: 0.4rem;
    }

    input, select {
      width: 100%;
      padding: 0.7rem 0.85rem;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface-2);
      color: var(--text);
      font-size: 0.95rem;
    }

    .btn-primary {
      padding: 0.75rem 1.2rem;
      border: none;
      border-radius: 10px;
      background: var(--accent);
      color: #fff;
      font-weight: 600;
      font-size: 0.92rem;
      cursor: pointer;
    }

    .btn-primary:hover {
      background: var(--accent-hover);
    }

    .saved-msg {
      margin-left: 0.75rem;
      font-size: 0.85rem;
      color: #6ee7b7;
    }

    .pref-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }

    .pref-item {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 0.85rem 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.9rem;
    }

    .pref-key { color: var(--muted); }
    .pref-val { font-weight: 600; }
  </style>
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
          <div class="stat-num"></div>
        </div>
        <div class="stat-box">
          <div class="stat-num">Agent ID</div>
          <div class="stat-label"><?php echo htmlspecialchars($agent_id); ?></div>
        </div>
      </div>
    </section>

    <div class="grid">
        <section class="card">
            <h2>Account Details</h2>
            <form id="profileForm" method="POST">
                <div class="field">
                    <label for="nameInput">Full Name</label>
                    <input id="nameInput" name="a_full_name" type="text" value="<?php echo htmlspecialchars($fullName); ?>" readonly
                            style="opacity: 0.80; cursor: not-allowed;"
                    />
                </div>

                <div class="field">
                    <label for="emailInput">Email Address</label>
                    <input id="emailInput" name="a_email" type="email" value="<?php echo htmlspecialchars($a_email); ?>" required />
                </div>

                <div class="field">
                    <label for="area">Area</label>
                    <input id="areaPref" name="area" type="text" placeholder="Enter designated area" value="<?php echo htmlspecialchars($area); ?>" />
                </div>

                <div class="field">
                    <label for="license_num">License Number</label>
                    <input id="license_num" name="license_num" type="text" placeholder="Enter license number" value="<?php echo htmlspecialchars($license_num); ?>" />
                </div>

                <div class="field">
                    <label for="m_properties">Managed Properties</label>
                    <input id="m_properties" name="m_properties" type="text" placeholder="Enter properties" value="<?php echo htmlspecialchars($m_properties); ?>" />
                </div>

                <!--Change Password-->
                <div class="field">
                    <label for="current_password">Current Password</label>
                    <input id="current_password" name="current_password" type="password" placeholder="Enter current password" minlength="8"/>
                </div>
                <div class="field">
                    <label for="a_password">New Password</label>
                    <input id="a_password" name="a_password" type="password" placeholder="Enter new password" minlength="8"/>
                </div>
                <button class="btn-primary" type="submit">Save Changes</button>
                <span class="saved-msg" id="savedMsg"></span>
            </form>
        </section>

      <aside class="card">
        <h2>Current Summary</h2>
        <ul class="pref-list">
          <li class="pref-item">
            <span class="pref-key">Focus Category</span>
            <span class="pref-val" id="summaryCategory">Apartments</span>
          </li>
          <li class="pref-item">
            <span class="pref-key">Preferred Area</span>
            <span class="pref-val" id="summaryArea"></span>
          </li>
          <li class="pref-item">
            <span class="pref-key"></span>
            <span class="pref-val"></span>
          </li>
        </ul>
      </aside>
    </div>
  </main>

  <script>
    const profileForm = document.getElementById('profileForm');
    const savedMsg = document.getElementById('savedMsg');

    profileForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const email = document.getElementById('emailInput').value.trim();
      const area = document.getElementById('areaPref').value.trim();

      document.getElementById('displayEmail').textContent = `${email} • Member since 2025`;
      document.getElementById('summaryArea').textContent = area || 'Any';

      savedMsg.textContent = 'Saved';
      setTimeout(() => { savedMsg.textContent = ''; }, 2500);
    });
  </script>
</body>
</html>