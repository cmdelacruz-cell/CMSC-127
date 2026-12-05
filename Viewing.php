<?php
include('db.php');

$message = "";

if (isset($_POST['submit_viewing'])) {
    $client_id    = $_POST['client_id'];
    $listing_id   = $_POST['listing_id'];
    $agent_id     = $_POST['agent_id'];
    $scheduled_at = $_POST['scheduled_at'];

    $stmt = $conn->prepare("INSERT INTO viewings (client_id, listing_id, agent_id, scheduled_at, status) VALUES (?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("ssss", $client_id, $listing_id, $agent_id, $scheduled_at);

    if ($stmt->execute()) {
        $message = "<p style='color: #86efac; margin-bottom: 1rem;'>Viewing appointment requested successfully!</p>";
    } else {
        $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error saving viewing: " . htmlspecialchars($stmt->error) . "</p>";
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Viewing Appointment — Balay</title>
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
      max-width: 850px;
      margin: 2.5rem auto;
      padding: 0 1.5rem;
    }

    .pill {
      display: inline-block;
      padding: 0.3rem 0.85rem;
      border-radius: 999px;
      background: var(--accent-soft);
      border: 1px solid rgba(225, 29, 72, 0.35);
      color: #fda4af;
      font-size: 0.8rem;
      margin-bottom: 0.75rem;
    }

    h1 {
      font-size: 2rem;
      margin-bottom: 0.4rem;
    }

    .grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 1.5rem;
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

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
      align-items: center;
    }

    @media (max-width: 560px) {
      .form-row { grid-template-columns: 1fr; }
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

    input, select, textarea {
      width: 100%;
      padding: 0.7rem 0.85rem;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface-2);
      color: var(--text);
      font-size: 0.95rem;
    }

    input:focus, select:focus, textarea:focus {
      outline: none;
      border-color: var(--accent-hover);
    }

    .btn-primary {
      width: 100%;
      padding: 0.8rem 1.2rem;
      border: none;
      border-radius: 10px;
      background: var(--accent);
      color: #fff;
      font-weight: 600;
      font-size: 0.95rem;
      cursor: pointer;
    }

    .btn-primary:hover {
      background: var(--accent-hover);
    }

    .appt-item {
      border: 1px solid var(--border);
      background: var(--surface-2);
      border-radius: 12px;
      padding: 1rem;
      margin-bottom: 0.9rem;
    }

    .appt-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.5rem;
      margin-bottom: 0.35rem;
    }

    .appt-title {
      font-weight: 600;
      font-size: 0.98rem;
    }

    .appt-meta {
      font-size: 0.85rem;
      color: var(--muted);
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <a class="brand" href="mainpage.php">
      <span>Balay</span>
    </a>
    <ul class="nav-links">
      <li><a href="mainpage.php">Home</a></li>
      <li><a href="listing.php">Listing</a></li>
      <li><a class="active" href="Viewing.php">Viewing</a></li>
      <li><a href="profile.php">Profile</a></li>
    </ul>
  </nav>

  <main class="container">
    <span class="pill">Get to know your next home</span>
    <h1>Schedule a Viewing Appointment</h1>

    <div class="grid">
      <section class="card">
        <h2>Book New Viewing</h2>
        <?php echo $message; ?>

        <form method="POST" action="Viewing.php">
          <div class="field">
            <label for="clientInput">Client ID</label>
            <input id="clientInput" name="client_id" type="text" required />
          </div>

          <div class="form-row">
            <div class="field">
              <label for="listingInput">Property / Listing ID</label>
              <input id="listingInput" name="listing_id" type="text" required />
            </div>
            <div class="field">
              <label for="agentID">Agent ID</label>
              <input id="agentID" name="agent_id" type="text" required />
            </div>
          </div>

          <div class="field">
              <label for="scheduled_at">Date and Time</label>
              <input id="scheduled_at" type="datetime-local" name="scheduled_at" required>
          </div>

          <button class="btn-primary" type="submit" name="submit_viewing">Request Viewing</button>
        </form>
      </section>

      <section class="card">
        <h2>Scheduled Viewings</h2>
        <?php
        $result = $conn->query("SELECT * FROM viewings ORDER BY scheduled_at DESC");

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo '<div class="appt-item">';
                echo '  <div class="appt-top">';
                echo '    <span class="appt-title">Listing #' . htmlspecialchars($row['listing_id']) . ' (Client #' . htmlspecialchars($row['client_id']) . ')</span>';
                echo '    <span class="pill" style="margin:0;">' . htmlspecialchars($row['status']) . '</span>';
                echo '  </div>';
                echo '  <p class="appt-meta">Agent #' . htmlspecialchars($row['agent_id']) . ' • ' . htmlspecialchars($row['scheduled_at']) . '</p>';
                echo '</div>';
            }
        } else {
            echo '<p class="appt-meta">No viewing appointments scheduled yet.</p>';
        }
        ?>
      </section>
    </div>
  </main>
</body>
</html>