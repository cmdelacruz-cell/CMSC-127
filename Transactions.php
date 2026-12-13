<?php
// Database connection
$host = 'localhost';
$dbname = 'realestate_db';
$username = 'root';
$password = '';

$conn = mysqli_connect($host, $username, $password, $dbname);
if (!$conn) {
    die("Connection failed! " . mysqli_connect_error());
}

$edit_data = null;
$error_msg = "";


// create function
// Add transaction and optionally register a new client
if (isset($_POST['add'])) {

    $listing_id      = $_POST['listing_id'];
    $client_id       = $_POST['client_id'];
    $agent_id        = $_POST['agent_id'];
    $final_price     = $_POST['final_price'];
    $commission_rate = $_POST['commission_rate'];
    $contract_date   = $_POST['contract_date'];
    $closing_date    = !empty($_POST['closing_date']) ? $_POST['closing_date'] : null;
    $deal_status     = $_POST['deal_status'];

    mysqli_begin_transaction($conn);
    $save_ok = true;

    // Register a new client if "+ Add New Client" was selected
    if ($client_id === 'new') {

        $first_name  = trim($_POST['new_c_first_name'] ?? '');
        $last_name   = trim($_POST['new_c_last_name'] ?? '');
        $contact_num = trim($_POST['new_c_contact_num'] ?? '');
        $email       = trim($_POST['new_c_email'] ?? '');
        $client_type = trim($_POST['new_client_type'] ?? '');

        if ($first_name === '' || $last_name === '' || $client_type === '') {
            $error_msg = "Please complete the required client details.";
            $save_ok = false;
        }

        if ($save_ok) {
            $client_stmt = mysqli_prepare(
                $conn,
                "INSERT INTO client
                (c_first_name, c_last_name, c_contact_num, c_email, client_type, agent_id)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            if ($client_stmt) {
                mysqli_stmt_bind_param(
                    $client_stmt,
                    "sssssi",
                    $first_name,
                    $last_name,
                    $contact_num,
                    $email,
                    $client_type,
                    $agent_id
                );

                if (mysqli_stmt_execute($client_stmt)) {
                    // Retrieve the newly created client ID
                    $client_id = mysqli_insert_id($conn);
                } else {
                    $error_msg = "Client registration failed: " . mysqli_stmt_error($client_stmt);
                    $save_ok = false;
                }

                mysqli_stmt_close($client_stmt);
            } else {
                $error_msg = "Client query failed: " . mysqli_error($conn);
                $save_ok = false;
            }
        }
    }

    // Save the transaction after the client is successfully registered
    if ($save_ok) {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO transactions
            (listing_id, client_id, agent_id, final_price, commission_rate,
             contract_date, closing_date, deal_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "iiiddsss",
                $listing_id,
                $client_id,
                $agent_id,
                $final_price,
                $commission_rate,
                $contract_date,
                $closing_date,
                $deal_status
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_commit($conn);
                header("Location: Transactions.php?msg=added");
                exit();
            } else {
                $error_msg = "Transaction failed: " . mysqli_stmt_error($stmt);
                $save_ok = false;
            }

            mysqli_stmt_close($stmt);
        } else {
            $error_msg = "Transaction query failed: " . mysqli_error($conn);
            $save_ok = false;
        }
    }

    // Undo the client insertion if saving the transaction fails
    if (!$save_ok) {
        mysqli_rollback($conn);
    }
}

// Edit or update function
if (isset($_POST['update'])) {
    $transaction_id  = $_POST['transaction_id'];
    $listing_id      = $_POST['listing_id'];
    $client_id       = $_POST['client_id'];
    $agent_id        = $_POST['agent_id'];
    $final_price     = $_POST['final_price'];
    $commission_rate = $_POST['commission_rate'];
    $contract_date   = $_POST['contract_date'];
    $closing_date    = !empty($_POST['closing_date']) ? $_POST['closing_date'] : null;
    $deal_status     = $_POST['deal_status'];

    $stmt = mysqli_prepare($conn, "UPDATE transactions SET listing_id = ?, client_id = ?, agent_id = ?, final_price = ?, commission_rate = ?, contract_date = ?, closing_date = ?, deal_status = ? WHERE transaction_id = ?");
    mysqli_stmt_bind_param($stmt, "iiiddsssi", $listing_id, $client_id, $agent_id, $final_price, $commission_rate, $contract_date, $closing_date, $deal_status, $transaction_id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: Transactions.php?msg=updated");
        exit();
    } else {
        $error_msg = "Update failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// Delete function
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM transactions WHERE transaction_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        header("Location: Transactions.php?msg=deleted");
        exit();
    } else {
        $error_msg = "Delete failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// Fetch single row for editing
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM transactions WHERE transaction_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $edit_data = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

// fetch dropdown lists
$listings_res  = mysqli_query($conn, "SELECT l.listing_id, l.listing_type, p.property_type FROM listings l LEFT JOIN property_info p ON l.property_id = p.property_id ORDER BY l.listing_id ASC");
$listings_list = mysqli_fetch_all($listings_res, MYSQLI_ASSOC);

$clients_res   = mysqli_query($conn, "SELECT client_id, c_first_name, c_last_name FROM client ORDER BY client_id ASC");
$clients_list  = mysqli_fetch_all($clients_res, MYSQLI_ASSOC);

$agents_res    = mysqli_query($conn, "SELECT agent_id, a_first_name, a_last_name FROM agent ORDER BY agent_id ASC");
$agents_list   = mysqli_fetch_all($agents_res, MYSQLI_ASSOC);
$trans_res    = mysqli_query($conn, "SELECT t.*, c.c_first_name, c.c_last_name, a.a_first_name, a.a_last_name, l.listing_type
                                     FROM transactions t
                                     LEFT JOIN client c ON t.client_id = c.client_id
                                     LEFT JOIN agent a ON t.agent_id = a.agent_id
                                     LEFT JOIN listings l ON t.listing_id = l.listing_id
                                     ORDER BY t.transaction_id DESC");
$transactions = mysqli_fetch_all($trans_res, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Transactions Balay</title>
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

    .nav-links a { color: var(--muted); text-decoration: none; }
    .nav-links a.active, .nav-links a:hover { color: var(--text); }

    .container {
      max-width: 1200px;
      margin: 2.5rem auto;
      padding: 0 1.5rem;
    }

    .header-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    h1 { font-size: 1.9rem; }

    .alert {
      padding: 0.8rem 1rem;
      border-radius: 10px;
      margin-bottom: 1.25rem;
      font-size: 0.9rem;
    }
    .alert-success {
      background: rgba(34, 197, 94, 0.15);
      border: 1px solid rgba(34, 197, 94, 0.35);
      color: #86efac;
    }
    .alert-error {
      background: var(--accent-soft);
      border: 1px solid rgba(225, 29, 72, 0.35);
      color: #fda4af;
    }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
    }

    .card h2 {
      font-size: 1.15rem;
      margin-bottom: 1rem;
    }

    .form-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 1rem;
    }

    @media (max-width: 860px) { .form-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 480px) { .form-grid { grid-template-columns: 1fr; } }

    label {
      display: block;
      font-size: 0.82rem;
      color: var(--muted);
      margin-bottom: 0.35rem;
    }

    input, select {
      width: 100%;
      padding: 0.65rem 0.8rem;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface-2);
      color: var(--text);
      font-size: 0.9rem;
    }

    input:focus, select:focus {
      outline: none;
      border-color: var(--accent-hover);
    }

    .btn {
      display: inline-block;
      padding: 0.65rem 1.1rem;
      border-radius: 10px;
      font-size: 0.9rem;
      font-weight: 600;
      text-decoration: none;
      border: none;
      cursor: pointer;
    }

    .btn-primary { background: var(--accent); color: #fff; }
    .btn-primary:hover { background: var(--accent-hover); }

    .btn-secondary {
      background: var(--surface-2);
      color: var(--text);
      border: 1px solid var(--border);
    }

    .btn-sm {
      padding: 0.35rem 0.7rem;
      font-size: 0.8rem;
      border-radius: 7px;
    }

    .btn-edit {
      background: rgba(59, 130, 246, 0.18);
      border: 1px solid rgba(59, 130, 246, 0.4);
      color: #93c5fd;
    }

    .btn-delete {
      background: rgba(225, 29, 72, 0.18);
      border: 1px solid rgba(225, 29, 72, 0.4);
      color: #fda4af;
    }

    .table-wrap { overflow-x: auto; }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.88rem;
    }

    th, td {
      padding: 0.85rem 0.75rem;
      text-align: left;
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }

    th {
      color: var(--muted);
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    tr:hover td { background: rgba(255, 255, 255, 0.02); }

    .subtext {
      display: block;
      font-size: 0.76rem;
      color: var(--muted);
    }

    .badge {
      padding: 0.22rem 0.65rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
    }
    .badge-paid {
      background: rgba(34, 197, 94, 0.16);
      color: #86efac;
      border: 1px solid rgba(34, 197, 94, 0.35);
    }
    .badge-unpaid {
      background: var(--accent-soft);
      color: #fda4af;
      border: 1px solid rgba(225, 29, 72, 0.35);
    }

    .actions {
      align-items: center;
      gap: 0.4rem;
      vertical-align: middle;
    }

    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      inset: 0;
      background: rgba(0, 0, 0, 0.6);
      justify-content: center;
      align-items: center;
     }

    .modal-content {
      background: var(--surface);
      padding: 25px;
      border-radius: 15px;
      width: 90%;
      max-width: 450px;
      max-height: 85vh;
      overflow-y: auto;
    }

    .modal-content input,
    .modal-content select {
      margin-bottom: 15px;
      border-radius: 10 px;
    }

    .modal-content button {
      display: inline-block;
      padding: 0.65rem 1.1rem;
      border-radius: 10px;
      font-size: 0.9rem;
      font-weight: 600;
      text-decoration: none;
      border: none;
      cursor: pointer;
      background-color: #ed8ab7;
    }

    .modal-content button:hover {
      background-color: #571030;
    }

    .modal-content {
    position: absolute;
    }

  .close-modal {
      position: absolute;
      top: 12px;
      right: 15px;
      background: transparent !important;
      border: none !important;
      color: #ed8ab7;
      font-size: 28px;
      font-weight: normal;
      cursor: pointer;
      padding: 0 !important;
      line-height: 1;
      width: auto;
  }

  .close-modal:hover {
      background: transparent !important;
      color: #db2777;
  }
  </style>
</head>
<body>
  <nav class="navbar">
    <a class="brand" href="mainpage.php">Balay</a>
    <ul class="nav-links">
      <li><a href="mainpage.php">Home</a></li>
      <li><a href="Listings.php">Listing</a></li>
      <li><a href="Viewing.php">Viewing</a></li>
      <li><a class="active" href="Transactions.php">Transactions</a></li>
      <li><a href="profile.php">Profile</a></li>
    </ul>
  </nav>

  <main class="container">
    <div class="header-bar">
      <h1>Manage Transactions</h1>
      <?php if ($edit_data): ?>
        <a href="Transactions.php" class="btn btn-secondary">+ Add New Mode</a>
      <?php endif; ?>
    </div>

    <?php if (isset($_GET['msg'])): ?>
      <div class="alert alert-success">
        <?php
          if ($_GET['msg'] === 'added') echo "Transaction added successfully!";
          if ($_GET['msg'] === 'updated') echo "Transaction updated successfully!";
          if ($_GET['msg'] === 'deleted') echo "Transaction deleted successfully!";
        ?>
      </div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <section class="card">
      <h2><?php echo $edit_data ? "Edit Transaction #" . htmlspecialchars($edit_data['transaction_id']) : "Add New Transaction"; ?></h2>
      <form method="POST" action="Transactions.php">
        <?php if ($edit_data): ?>
          <input type="hidden" name="transaction_id" value="<?php echo htmlspecialchars($edit_data['transaction_id']); ?>" />
        <?php endif; ?>

        <div class="form-grid">
          <div>
            <label>Listing</label>
              <select name="listing_id" required>
                <option value="">-- Select Listing --</option>
                <?php foreach ($listings_list as $l): ?>
                  <option value="<?php echo $l['listing_id']; ?>"<?php echo ($edit_data && $edit_data['listing_id'] == $l['listing_id']) ? 'selected' : ''; ?>>
                    #<?php echo htmlspecialchars($l['listing_id']) . " - " .
                                htmlspecialchars($l['property_type'] ?? 'Property') . " (" .
                                htmlspecialchars($l['listing_type'] ?? 'Listing') . ")";
                      ?>
                  </option>
              <?php endforeach; ?>
            </select>
          </div>


          <div>
            <label>Client</label>
              <select name="client_id" id="client_id" required>
                <option value="">-- Select Client --</option>

                <?php foreach ($clients_list as $c): ?>
                    <option value="<?php echo $c['client_id']; ?>"
                        <?php echo ($edit_data && $edit_data['client_id'] == $c['client_id']) ? 'selected' : ''; ?>>

                        #<?php echo htmlspecialchars($c['client_id'] . ' - ' . $c['c_first_name'] . ' ' . $c['c_last_name']); ?>

                    </option>
                <?php endforeach; ?>
                <option value="new">+ Add New Client</option>
            </select>
          </div>

          <!--Form for add new client-->
          <div id="newClientModal" class="modal">
            <div class="modal-content">
                <button type="button" class="close-modal" onclick="closeClientModal()">
                    &times;
                </button>

                <h2>Register New Client</h2>

                <label>First Name</label>
                <input type="text" name="new_c_first_name">

                <label>Last Name</label>
                <input type="text" name="new_c_last_name">

                <label>Contact Number</label>
                <input type="text" name="new_c_contact_num">

                <label>Email</label>
                <input type="email" name="new_c_email">

                <label>Client Type</label>
                <select name="new_client_type">
                    <option value="">-- Select Type --</option>
                    <option value="Exclusive">Exclusive</option>
                    <option value="Non-Exclusive">Non-Exclusive</option>
                </select>

                <div class="modal-actions">
                  <button type="button" onclick="submitTransaction()">
                      Done
                  </button>
                </div>
            </div>
          </div>

          <div>
            <label>Agent</label>
            <select name="agent_id" required>
              <option value="">-- Select Agent --</option>
              <?php foreach ($agents_list as $a): ?>
                <option value="<?php echo $a['agent_id']; ?>" <?php echo ($edit_data && $edit_data['agent_id'] == $a['agent_id']) ? 'selected' : ''; ?>>
                  #<?php echo htmlspecialchars($a['agent_id'] . ' - ' . $a['a_first_name'] . ' ' . $a['a_last_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Final Price (₱)</label>
            <input type="number" step="0.01" name="final_price" value="<?php echo $edit_data ? htmlspecialchars($edit_data['final_price']) : ''; ?>" required />
          </div>

          <div>
            <label>Commission Rate (Optional)</label>
            <input type="number" step="0.01" max="999.99" name="commission_rate" value="<?php echo $edit_data ? htmlspecialchars($edit_data['commission_rate']) : ''; ?>" />
          </div>

          <div>
            <label>Contract Date</label>
            <input type="date" name="contract_date" value="<?php echo $edit_data ? htmlspecialchars($edit_data['contract_date']) : ''; ?>" required />
          </div>

          <div>
            <label>Closing Date (Optional)</label>
            <input type="date" name="closing_date" value="<?php echo ($edit_data && $edit_data['closing_date']) ? htmlspecialchars($edit_data['closing_date']) : ''; ?>" />
          </div>

          <div>
            <label>Deal Status</label>
            <select name="deal_status" required>
              <option value="Paid" <?php echo ($edit_data && $edit_data['deal_status'] === 'Paid') ? 'selected' : ''; ?>>Paid</option>
              <option value="Unpaid" <?php echo ($edit_data && $edit_data['deal_status'] === 'Unpaid') ? 'selected' : ''; ?>>Unpaid</option>
            </select>
          </div>
        </div>

        <div style="margin-top: 1.1rem; display: flex; gap: 0.6rem;">
          <?php if ($edit_data): ?>
            <button type="submit" name="update" class="btn btn-primary">Update Transaction</button>
            <a href="Transactions.php" class="btn btn-secondary">Cancel</a>
          <?php else: ?>
          <button type="submit" name="add" id="saveTransactionBtn" class="btn btn-primary">
              Save Transaction
          </button>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <section class="card">
      <h2>All Transactions</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Listing</th>
              <th>Client</th>
              <th>Agent</th>
              <th>Final Price</th>
              <th>Commission</th>
              <th>Contract Date</th>
              <th>Closing Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($transactions) > 0): ?>
              <?php foreach ($transactions as $row): ?>
                <tr>
                  <td><strong>#<?php echo htmlspecialchars($row['transaction_id']); ?></strong></td>
                  <td>
                    #<?php echo htmlspecialchars($row['listing_id']); ?>
                    <span class="subtext"><?php echo htmlspecialchars($row['listing_type'] ?? ''); ?></span>
                  </td>
                  <td>
                    #<?php echo htmlspecialchars($row['client_id']); ?>
                    <span class="subtext"><?php echo htmlspecialchars(($row['c_first_name'] ?? '') . ' ' . ($row['c_last_name'] ?? '')); ?></span>
                  </td>
                  <td>
                    #<?php echo htmlspecialchars($row['agent_id']); ?>
                    <span class="subtext"><?php echo htmlspecialchars(($row['a_first_name'] ?? '') . ' ' . ($row['a_last_name'] ?? '')); ?></span>
                  </td>
                  <td>₱<?php echo number_format((float)$row['final_price'], 2); ?></td>
                  <td><?php echo htmlspecialchars($row['commission_rate']); ?></td>
                  <td><?php echo htmlspecialchars($row['contract_date']); ?></td>
                  <td><?php echo $row['closing_date'] ? htmlspecialchars($row['closing_date']) : '—'; ?></td>
                  <td>
                    <span class="badge <?php echo $row['deal_status'] === 'Paid' ? 'badge-paid' : 'badge-unpaid'; ?>">
                      <?php echo htmlspecialchars($row['deal_status']); ?>
                    </span>
                  </td>
                  <td class="actions">
                    <a href="Transactions.php?edit=<?php echo urlencode($row['transaction_id']); ?>" class="btn btn-sm btn-edit">Edit</a>
                    <a href="Transactions.php?delete=<?php echo urlencode($row['transaction_id']); ?>" class="btn btn-sm btn-delete" onclick="return confirm('Delete transaction #<?php echo htmlspecialchars($row['transaction_id']); ?>?');">Delete</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="10" style="text-align:center; color: var(--muted);">No transactions found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
  
  <!--JS for the Add Client popup-->
  <script>
    const transactionForm = document.querySelector('form');
    const clientDropdown = document.getElementById('client_id');
    const clientModal = document.getElementById('newClientModal');
    const saveButton = document.getElementById('saveTransactionBtn');

    let clientDetailsConfirmed = false;

    // Check when Save Transaction is clicked
    transactionForm.addEventListener('submit', function(event) {

        if (clientDropdown.value === 'new' && !clientDetailsConfirmed) {
            event.preventDefault();
            clientModal.style.display = 'flex';
        }

    });

    // Close the popup without submitting
    function closeClientModal() {
        clientModal.style.display = 'none';
    }

    // Continue submitting after clicking Done
    function submitTransaction() {
        clientDetailsConfirmed = true;
        clientModal.style.display = 'none';

        transactionForm.requestSubmit(saveButton);
    }
  </script>
</body>
</html>
