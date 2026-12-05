<?php
include('db.php');

$message = "";

if (isset($_POST['submit_transaction'])) {
    $listing_id      = $_POST['listing_id'];
    $client_id       = $_POST['client_id'];
    $agent_id        = $_POST['agent_id'];
    $final_price     = $_POST['final_price'];
    $commission_rate = $_POST['commission_rate'];
    $contract_date   = $_POST['contract_date'];
    $closing_date    = $_POST['closing_date'];
    $deal_status     = $_POST['deal_status'];

    try {
        $stmt = $conn->prepare("INSERT INTO transactions (listing_id, client_id, agent_id, final_price, commission_rate, contract_date, closing_date, deal_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $listing_id,
            $client_id,
            $agent_id,
            $final_price,
            $commission_rate,
            $contract_date,
            $closing_date,
            $deal_status
        ]);
        $message = "<p style='color: #86efac; margin-bottom: 1rem;'>Transaction recorded successfully!</p>";
    } catch (PDOException $e) {
        $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error saving transaction: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Transactions — Balay</title>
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

    .form-row-3 {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 1rem;
      align-items: center;
    }

    @media (max-width: 640px) {
      .form-row, .form-row-3 { grid-template-columns: 1fr; }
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
      margin-top: 0.5rem;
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
      margin-top: 0.2rem;
    }

    .badge-paid {
      padding: 0.25rem 0.75rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
      background: rgba(34, 197, 94, 0.16);
      border: 1px solid rgba(34, 197, 94, 0.35);
      color: #86efac;
    }

    .badge-unpaid {
      padding: 0.25rem 0.75rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
      background: var(--accent-soft);
      border: 1px solid rgba(225, 29, 72, 0.35);
      color: #fda4af;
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
      <li><a href="Viewing.php">Viewing</a></li>
      <li><a class="active" href="Transactions.php">Transactions</a></li>
      <li><a href="profile.php">Profile</a></li>
    </ul>
  </nav>

  <main class="container">
    <span class="pill">Record a property deal</span>
    <h1>Transactions</h1>

    <div class="grid">
      <section class="card">
        <h2>New Transaction</h2>
        <?php echo $message; ?>

        <form method="POST" action="Transactions.php">
          <div class="form-row-3">
            <div class="field">
              <label for="listing_id">Listing ID</label>
              <input id="listing_id" name="listing_id" type="number" placeholder="e.g., 12692" required />
            </div>
            <div class="field">
              <label for="client_id">Client ID</label>
              <input id="client_id" name="client_id" type="number" placeholder="e.g., 200144" required />
            </div>
            <div class="field">
              <label for="agent_id">Agent ID</label>
              <input id="agent_id" name="agent_id" type="number" placeholder="e.g., 5203" required />
            </div>
          </div>

          <div class="form-row">
            <div class="field">
              <label for="final_price">Final Price</label>
              <input id="final_price" name="final_price" type="number" step="0.01" placeholder="e.g., 5000000.00" required />
            </div>
            <div class="field">
              <label for="commission_rate">Commission Rate</label>
              <input id="commission_rate" name="commission_rate" type="number" step="0.01" max="999.99" placeholder="e.g., 5.00" required />
            </div>
          </div>

          <div class="form-row-3">
            <div class="field">
              <label for="contract_date">Contract Date</label>
              <input id="contract_date" name="contract_date" type="date" required />
            </div>
            <div class="field">
              <label for="closing_date">Closing Date</label>
              <input id="closing_date" name="closing_date" type="date" required />
            </div>
            <div class="field">
              <label for="deal_status">Deal Status</label>
              <select id="deal_status" name="deal_status" required>
                <option value="Paid">Paid</option>
                <option value="Unpaid">Unpaid</option>
              </select>
            </div>
          </div>

          <button class="btn-primary" type="submit" name="submit_transaction">Submit Transaction</button>
        </form>
      </section>

      <section class="card">
        <h2>Recorded Transactions</h2>
        <?php
        $stmt = $conn->query("SELECT * FROM transactions ORDER BY transaction_id DESC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) > 0) {
            foreach ($rows as $row) {
                $badgeClass = ($row['deal_status'] === 'Paid') ? 'badge-paid' : 'badge-unpaid';
                echo '<div class="appt-item">';
                echo '  <div class="appt-top">';
                echo '    <span class="appt-title">Transaction #' . htmlspecialchars($row['transaction_id']) . ' — Listing #' . htmlspecialchars($row['listing_id']) . '</span>';
                echo '    <span class="' . $badgeClass . '">' . htmlspecialchars($row['deal_status']) . '</span>';
                echo '  </div>';
                echo '  <p class="appt-meta">Client #' . htmlspecialchars($row['client_id']) . ' • Agent #' . htmlspecialchars($row['agent_id']) . '</p>';
                echo '  <p class="appt-meta">Final Price: ₱' . number_format((float)$row['final_price'], 2) . ' • Commission: ' . htmlspecialchars($row['commission_rate']) . '%</p>';
                echo '  <p class="appt-meta">Contract: ' . htmlspecialchars($row['contract_date']) . ' • Closing: ' . htmlspecialchars($row['closing_date']) . '</p>';
                echo '</div>';
            }
        } else {
            echo '<p class="appt-meta">No transactions recorded yet.</p>';
        }
        ?>
      </section>
    </div>
  </main>
</body>
</html>