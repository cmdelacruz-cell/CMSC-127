<?php
// Database connection
$host = 'localhost';
$dbname = 'realestate_db';
$username = 'root';
$password = '';

$conn = mysqli_connect($host, $username, $password, $dbname);
if (!$conn) {
    die("Connection failed!" . mysqli_connect_error());
}

$edit_data = null;
$error_msg = "";


// search funcion(links the client's name from another table to the viewing table)
if (isset($_GET['search'])) {
    $filtervalues = trim($_GET['search']);
    $query = "SELECT *
              FROM viewings v
              JOIN client c ON v.client_id = c.client_id
              JOIN agent a ON v.agent_id = a.agent_id
              WHERE CONCAT(c.c_first_name, ' ', c.c_last_name) LIKE ?
              OR CONCAT(a.a_first_name, ' ', a.a_last_name) LIKE ?";
    $search = "%" . $filtervalues . "%";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ss", $search, $search);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $viewings = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
}
// create function
if (isset($_POST['add'])) {
    $listing_id   = $_POST['listing_id'];
    $agent_id     = $_POST['agent_id'];
    $client_id    = $_POST['client_id'];
    $scheduled_at = str_replace("T", " ", $_POST['scheduled_at']);
    $status       = $_POST['status'];

    $stmt = mysqli_prepare($conn, "INSERT INTO viewings (listing_id, agent_id, client_id, scheduled_at, status) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iiiss", $listing_id, $agent_id, $client_id, $scheduled_at, $status);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: Viewing.php?msg=added");
        exit();
    } else {
        $error_msg = "Add failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

//edit or update function
if (isset($_POST['update'])) {
    $viewing_id   = $_POST['viewing_id'];
    $listing_id   = $_POST['listing_id'];
    $agent_id     = $_POST['agent_id'];
    $client_id    = $_POST['client_id'];
    $scheduled_at = str_replace("T", " ", $_POST['scheduled_at']);
    $status       = $_POST['status'];

    $stmt = mysqli_prepare($conn, "UPDATE viewings SET listing_id = ?, agent_id = ?, client_id = ?, scheduled_at = ?, status = ? WHERE viewing_id = ?");
    mysqli_stmt_bind_param($stmt, "iiissi", $listing_id, $agent_id, $client_id, $scheduled_at, $status, $viewing_id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: Viewing.php?msg=updated");
        exit();
    } else {
        $error_msg = "Update failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// delete function
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM viewings WHERE viewing_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        header("Location: Viewing.php?msg=deleted");
        exit();
    } else {
        $error_msg = "Delete failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// fetch single row for editing
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM viewings WHERE viewing_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $edit_data = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

// fetch dropdown lists(to show the existing viewing in the table) ito yung need para makuha yung data from the database
$listings_res  = mysqli_query($conn, "SELECT l.listing_id, l.listing_type, p.property_type FROM listings l JOIN property_info p ON l.property_id = p.property_id ORDER BY l.listing_id ASC");
$listings_list = mysqli_fetch_all($listings_res, MYSQLI_ASSOC);

$clients_res   = mysqli_query($conn, "SELECT client_id, c_first_name, c_last_name FROM client ORDER BY client_id ASC");
$clients_list  = mysqli_fetch_all($clients_res, MYSQLI_ASSOC);

$agents_res    = mysqli_query($conn, "SELECT agent_id, a_first_name, a_last_name FROM agent ORDER BY agent_id ASC");
$agents_list   = mysqli_fetch_all($agents_res, MYSQLI_ASSOC);


// SEARCH VIEWINGS
$search = trim($_GET['search'] ?? '');
$sql = "SELECT
            v.*,
            c.c_first_name,
            c.c_last_name,
            a.a_first_name,
            a.a_last_name,
            l.listing_type
        FROM viewings v
        JOIN client c ON v.client_id = c.client_id
        JOIN agent a ON v.agent_id = a.agent_id
        JOIN listings l ON v.listing_id = l.listing_id";

if ($search !== '') {
    $sql .= " WHERE c.c_first_name LIKE ?
              OR c.c_last_name LIKE ?
              OR CONCAT(c.c_first_name, ' ', c.c_last_name) LIKE ?
              OR a.a_first_name LIKE ?
              OR a.a_last_name LIKE ?";
}

$sql .= " ORDER BY v.viewing_id DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($search !== '') {
    $keyword = "%" . $search . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "sssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );
}

mysqli_stmt_execute($stmt);

$viewings_res = mysqli_stmt_get_result($stmt);
$viewings = mysqli_fetch_all($viewings_res, MYSQLI_ASSOC);

mysqli_stmt_close($stmt);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Viewing Appointment</title>
  <style>
    :root {
      --bg: #f5f0e6;
       --surface: #fffdf8;
            --surface-2: #f4eee3;
            --border: #e3d8c7;
            --text: #3e352b;
            --muted: #887b6c;
            --accent: #8b7355;
            --accent-hover: #6f5a42;
            --accent-soft: #eee5d7;
}
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Inter', serif;
      color: var(--text);
      min-height: 100vh;
      line-height: 1.5;
    }
  /*navigation bar */
    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 2rem;
      border-bottom: 1px solid var(--border);
      background: var(--surface);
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
      max-width: 1150px;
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
      border: 1px solid rgba(189, 171, 175, 0.35);
      color: #fda4af;
    }


    .viewing-layout {
      display: grid;
      grid-template-columns: minmax(280px, 0.8fr) minmax(0, 1.8fr);
      gap: 1.5rem;
      align-items: start;
    }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 1.5rem;
      box-shadow: 0 3px 12px rgba(70, 50, 25, 0.04);
    }

    .card h2 {
      font-size: 1.15rem;
      margin-bottom: 1.2rem;
      color: var(--text);
    }

    .form-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 1rem;
    }

    label {
      display: block;
      font-size: 0.82rem;
      color: var(--muted);
      margin-bottom: 0.35rem;
    }

    input,select {
      width: 100%;
      padding: 0.7rem 0.8rem;
      border-radius: 9px;
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--text);
      font-size: 0.9rem;
    }

    input:focus,
      select:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 2px rgba(139, 115, 85, 0.12);
      }


    @media (max-width: 760px) { .form-grid { grid-template-columns: 1fr; } }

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
    .table-search {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.2rem;
}

.table-search input {
    flex: 1;
    min-width: 0;
    background: var(--surface-2);
}

.table-search button,
.table-search a {
    white-space: nowrap;
}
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
      vertical-align: middle;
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
    /* status badge */
    .badge {
      padding: 0.22rem 0.65rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
      background: var(--accent-soft);
      color: #2c43b9;
      border: 1px solid rgba(225, 29, 72, 0.35);
    }

    .badge-sold {
      background: rgba(34, 197, 94, 0.16);
      color: #005a0f;
      border: 1px solid rgba(34, 197, 94, 0.35);
    }

    
    .actions {
      align-items: center;
      gap: 0.4rem;
      vertical-align: middle;
    }

    
  </style>
</head>
<body>
  <nav class="navbar">
    <a class="brand" href="mainpage.php">Balay</a>
    <ul class="nav-links">
      <li><a href="mainpage.php">Home</a></li>
      <li><a href="Listings.php">Listing</a></li>
      <li><a class="active" href="Viewing.php">Viewing</a></li>
      <li><a href="Transactions.php">Transactions</a></li>
      <li><a href="profile.php">Profile</a></li>
    </ul>
  </nav>

  
<div class="viewing-layout">

    <!-- edit form -->
    <section class="card">
        <h2>
            <?php echo $edit_data
                ? "Edit Viewing #" . htmlspecialchars($edit_data['viewing_id'])
                : "Schedule New Viewing"; ?>
        </h2>

        <form method="POST" action="Viewing.php">

            <?php if ($edit_data): ?>
                <input type="hidden" name="viewing_id"
                    value="<?php echo htmlspecialchars($edit_data['viewing_id']); ?>">
            <?php endif; ?>

            <?php
                $formatted_dt = "";
                if ($edit_data && !empty($edit_data['scheduled_at'])) {
                    $formatted_dt = date('Y-m-d\TH:i', strtotime($edit_data['scheduled_at']));
                }
            ?>

            <div class="form-grid">
                <!-- ito yung need para makita sa form yung choices(listing) para sa listing_id !-->
                <div>
                    <label>Listing</label>
                    <select name = "listing_id" required>
                      <option value ="" > Select listing </option>
                         <?php foreach ($listings_list as $a): ?>
                            <option value="<?php echo $a['listing_id']; ?>"
                                <?php echo ($edit_data && $edit_data['listing_id'] == $a['listing_id']) ? 'selected' : ''; ?>>
                                #<?php echo htmlspecialchars($a['listing_id']. ' - ' . $a['listing_type'] . ' ' . $a['property_type']); ?>
                            </option>
                        <?php endforeach; ?>
                  </select> 


                </div>

                <div>
                    <label>Agent</label>
                    <select name="agent_id" required>
                        <option value="">Select Agent</option>

                        <?php foreach ($agents_list as $a): ?>
                            <option value="<?php echo $a['agent_id']; ?>"
                                <?php echo ($edit_data && $edit_data['agent_id'] == $a['agent_id']) ? 'selected' : ''; ?>>
                                #<?php echo htmlspecialchars($a['agent_id'] . ' - ' . $a['a_first_name'] . ' ' . $a['a_last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
              <!-- client field form -->
                <div>
                    <label>Client</label>
                    <select name = "client_id" required>
                      <option value =""> Select client </option>
                          <?php foreach ($clients_list as $a): ?>
                              <option value="<?php echo $a['client_id']; ?>"
                                  <?php echo ($edit_data && $edit_data['client_id'] == $a['client_id']) ? 'selected' : ''; ?>>
                                  #<?php echo htmlspecialchars($a['client_id']. ' - ' . $a['c_first_name'] . ' ' . $a['c_last_name']); ?>
                              </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Date and Time</label>
                    <input type="datetime-local" name="scheduled_at"
                        value="<?php echo htmlspecialchars($formatted_dt); ?>" required>
                </div>

                <div>
                    <label>Status</label>
                    <select name="status" required>
                        <?php
                            $statuses = ['Pending', 'Deciding', 'Confirmed', 'Sold', 'Completed', 'Cancelled'];

                            foreach ($statuses as $st):
                        ?>
                            <option value="<?php echo $st; ?>"
                                <?php echo ($edit_data && $edit_data['status'] === $st) ? 'selected' : ''; ?>>
                                <?php echo $st; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div style="margin-top: 1.1rem; display: flex; gap: 0.6rem;">
                <?php if ($edit_data): ?>
                    <button type="submit" name="update" class="btn btn-primary">
                        Update Viewing
                    </button>

                    <a href="Viewing.php" class="btn btn-secondary">Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add" class="btn btn-primary">
                        Save Viewing
                    </button>
                <?php endif; ?>
            </div>

        </form>
    </section>


    <!-- viewing records -->
    <section class="card">

        <h2>Scheduled Viewings</h2>

      
<!-- search !-->
  <form method="GET" action="Viewing.php" class="table-search">

    <input
        type="text"
        name="search"
        placeholder="Search by client or agent name..."
        value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
    >

    <button type="submit" class="btn btn-primary">
        Search
    </button>

    <a href="Viewing.php" class="btn btn-secondary">
        Clear
    </a>

  </form>

        <!-- viewing table -->
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Viewing ID</th>
                        <th>Listing</th>
                        <th>Client</th>
                        <th>Agent</th>
                        <th>Scheduled At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($viewings) > 0): ?>

                        <?php foreach ($viewings as $row): ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo htmlspecialchars($row['viewing_id']); ?></strong>
                                </td>

                                <td>
                                    #<?php echo htmlspecialchars($row['listing_id']); ?>
                                    <span class="subtext">
                                        <?php echo htmlspecialchars($row['listing_type'] ?? ''); ?>
                                    </span>
                                </td>

                                <td>
                                    #<?php echo htmlspecialchars($row['client_id']); ?>
                                    <span class="subtext">
                                        <?php echo htmlspecialchars(($row['c_first_name'] ?? '') . ' ' . ($row['c_last_name'] ?? '')); ?>
                                    </span>
                                </td>

                                <td>
                                    #<?php echo htmlspecialchars($row['agent_id']); ?>
                                    <span class="subtext">
                                        <?php echo htmlspecialchars(($row['a_first_name'] ?? '') . ' ' . ($row['a_last_name'] ?? '')); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['scheduled_at']); ?>
                                </td>

                                <td>
                                    <span class="badge <?php echo ($row['status'] === 'Sold' || $row['status'] === 'Completed') ? 'badge-sold' : ''; ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>

                                <td class="actions">
                                    <a href="Viewing.php?edit=<?php echo urlencode($row['viewing_id']); ?>"
                                        class="btn btn-sm btn-edit">Edit</a>

                                    <a href="Viewing.php?delete=<?php echo urlencode($row['viewing_id']); ?>"
                                        class="btn btn-sm btn-delete"
                                        onclick="return confirm('Delete this viewing?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; color:var(--muted);">
                                No viewing appointments found.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

</div>
</section>
  </main>
</body>
</html>
