<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['account_type'] ?? '') !== 'agent') {
    header('Location: index.php');
    exit();
}

$agent_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    'SELECT agent_id, a_first_name, a_last_name, a_email,
            area, license_num, m_properties
     FROM agent
     WHERE agent_id = ?
     LIMIT 1'
);
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$agent = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$agent) {
    die('Agent account not found.');
}

$full_name = trim($agent['a_first_name'] . ' ' . $agent['a_last_name']);
$initials = strtoupper(
    substr($agent['a_first_name'], 0, 1) .
    substr($agent['a_last_name'], 0, 1)
);

$properties_count = 0;
$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM property_info WHERE agent_id = ?');
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$properties_count = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$listings_count = 0;
$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM listings WHERE agent_id = ?');
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$listings_count = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$viewings_count = 0;
$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM viewings WHERE agent_id = ?');
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$viewings_count = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$transactions_count = 0;
$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM transactions WHERE agent_id = ?');
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$transactions_count = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$total_commission_rate = 0.0;
$stmt = $conn->prepare(
    'SELECT COALESCE(SUM(commission_rate), 0) AS total_rate
     FROM transactions
     WHERE agent_id = ?'
);
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$total_commission_rate = (float) $stmt->get_result()->fetch_assoc()['total_rate'];
$stmt->close();

$properties = [];
$stmt = $conn->prepare(
    'SELECT property_id, property_type, price, city,
            availability
     FROM property_info
     WHERE agent_id = ?
     ORDER BY property_id DESC'
);
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$properties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$recent_listings = [];
$stmt = $conn->prepare(
    'SELECT l.listing_id, l.listing_type, p.property_type,
            p.city, p.price
     FROM listings l
     JOIN property_info p ON p.property_id = l.property_id
     WHERE l.agent_id = ?
     ORDER BY l.listing_id DESC'
);
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$recent_listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$recent_viewings = [];
$stmt = $conn->prepare(
    'SELECT v.viewing_id, v.scheduled_at, v.status,
            v.listing_id, c.c_first_name, c.c_last_name
     FROM viewings v
     JOIN client c ON c.client_id = v.client_id
     WHERE v.agent_id = ?
     ORDER BY v.scheduled_at DESC'
);
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$recent_viewings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$recent_transactions = [];
$stmt = $conn->prepare(
    'SELECT t.transaction_id, t.final_price, t.commission_rate,
            t.contract_date, t.deal_status,
            c.c_first_name, c.c_last_name
     FROM transactions t
     JOIN client c ON c.client_id = t.client_id
     WHERE t.agent_id = ?
     ORDER BY t.contract_date DESC'
);
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$recent_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function peso($amount) {
    return '₱' . number_format((float) $amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Dashboard - BALAY</title>
    <style>
        :root {
            --bg: #f7f8f9;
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
            min-height: 100vh;
            background: #f7f8f9;
            color: var(--text);
            font-family: 'Inter', serif;
            line-height: 1.5;
        }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--border);
            background: var(--surface);
        }

        .brand {
            color: var(--text);
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 700;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            list-style: none;
        }

        .nav-links a {
            color: var(--muted);
            text-decoration: none;
            font-size: 0.92rem;
        }

        .nav-links a:hover,
        .nav-links a.active { color: var(--text); }

        .container {
            max-width: 1180px;
            margin: 2.5rem auto;
            padding: 0 1.5rem 3rem;
        }

        .dashboard-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 1.5rem;
        }

        .dashboard-header h1 {
            margin-bottom: 4px;
            font-size: 1.8rem;
        }

        .dashboard-header p { color: var(--muted); }

        .agent-avatar {
            display: grid;
            width: 58px;
            height: 58px;
            place-items: center;
            border: 1px solid var(--border);
            border-radius: 50%;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 1.15rem;
            font-weight: 700;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 1.5rem;
        }

        .stat-card,
        .section-card {
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--surface);
        }

        .stat-card {
            min-height: 130px;
            padding: 1.1rem;
        }

        .stat-card h2 {
            margin-bottom: 14px;
            color: var(--muted);
            font-size: 0.82rem;
            font-weight: 600;
        }

        .stat-value {
            color: var(--text);
            font-size: 1.8rem;
            font-weight: 800;
        }

        .stat-link {
            display: inline-block;
            margin-top: 8px;
            color: var(--accent);
            font-size: 0.78rem;
            text-decoration: none;
            font-weight: 700;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .section-card { overflow: hidden; }

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.1rem;
            border-bottom: 1px solid var(--border);
        }

        .section-heading h2 { font-size: 1rem; }

        .section-heading a {
            color: var(--accent);
            font-size: 0.8rem;
            text-decoration: none;
            font-weight: 700;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
        }

        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: var(--surface-2);
            color: var(--muted);
            font-size: 0.75rem;
        }

        tbody tr:last-child td { border-bottom: 0; }

        .empty-state {
            padding: 24px;
            color: var(--muted);
            text-align: center;
            font-size: 0.85rem;
        }

        .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 0.72rem;
            font-weight: 700;
        }

        @media (max-width: 980px) {
            .stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 720px) {
            .navbar { align-items: flex-start; flex-direction: column; }
            .nav-links { flex-wrap: wrap; gap: 10px 18px; }
            .container { padding-inline: 1rem; }
            .dashboard-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 460px) {
            .stats-grid { grid-template-columns: 1fr; }
            .dashboard-header { align-items: flex-start; }
        }
    </style>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <nav class="navbar">
        <a class="brand" href="agent_dashboard.php">BALAY</a>
        <?php include 'link.php'; ?>
    </nav>

    <main class="container">
        <header class="dashboard-header">
            <div>
                <h1>Welcome back, <?= htmlspecialchars($full_name) ?></h1>
            </div>
            <div class="agent-avatar"><?= htmlspecialchars($initials ?: 'A') ?></div>
        </header>

        <section class="stats-grid" aria-label="Agent summary">
            <article class="stat-card">
                <h2>Properties Handled</h2>
                <div class="stat-value"><?= $properties_count ?></div>
                <a class="stat-link" href="Listings.php">Manage listings</a>
            </article>

            <article class="stat-card">
                <h2>Total Commission Rate</h2>
                <div class="stat-value"><?= number_format($total_commission_rate, 2) ?>%</div>
                <a class="stat-link" href="Transactions.php">View transactions</a>
            </article>

            <article class="stat-card">
                <h2>Listings</h2>
                <div class="stat-value"><?= $listings_count ?></div>
                <a class="stat-link" href="Listings.php">View listings</a>
            </article>

            <article class="stat-card">
                <h2>Viewings</h2>
                <div class="stat-value"><?= $viewings_count ?></div>
                <a class="stat-link" href="Viewing.php">View viewings</a>
            </article>

            <article class="stat-card">
                <h2>Transactions</h2>
                <div class="stat-value"><?= $transactions_count ?></div>
                <a class="stat-link" href="Transactions.php">View transactions</a>
            </article>
        </section>

        <section class="dashboard-grid">
            <article class="section-card">
                <header class="section-heading">
                    <h2>Handled Properties</h2>
                    <a href="Listings.php">View all</a>
                </header>
                <?php if ($properties): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Property</th><th>Location</th><th>Price</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($properties as $property): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($property['property_type']) ?> #<?= htmlspecialchars($property['property_id']) ?></td>
                                        <td><?= htmlspecialchars($property['city']) ?></td>
                                        <td><?= peso($property['price']) ?></td>
                                        <td><span class="status"><?= htmlspecialchars($property['availability']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">No properties have been assigned.</div>
                <?php endif; ?>
            </article>

            <article class="section-card">
                <header class="section-heading">
                    <h2>All Listings</h2>
                    <a href="Listings.php">View all</a>
                </header>
                <?php if ($recent_listings): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Listing</th><th>Type</th><th>Location</th><th>Price</th></tr></thead>
                            <tbody>
                                <?php foreach ($recent_listings as $listing): ?>
                                    <tr>
                                        <td>#<?= htmlspecialchars($listing['listing_id']) ?></td>
                                        <td><?= htmlspecialchars($listing['listing_type']) ?></td>
                                        <td><?= htmlspecialchars($listing['city']) ?></td>
                                        <td><?= peso($listing['price']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">No listings found.</div>
                <?php endif; ?>
            </article>

            <article class="section-card">
                <header class="section-heading">
                    <h2>All Viewings</h2>
                    <a href="Viewing.php">View all</a>
                </header>
                <?php if ($recent_viewings): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Client</th><th>Listing</th><th>Schedule</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($recent_viewings as $viewing): ?>
                                    <tr>
                                        <td><?= htmlspecialchars(trim($viewing['c_first_name'] . ' ' . $viewing['c_last_name'])) ?></td>
                                        <td>#<?= htmlspecialchars($viewing['listing_id']) ?></td>
                                        <td><?= date('M d, Y h:i A', strtotime($viewing['scheduled_at'])) ?></td>
                                        <td><span class="status"><?= htmlspecialchars($viewing['status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">No viewings found.</div>
                <?php endif; ?>
            </article>

            <article class="section-card">
                <header class="section-heading">
                    <h2>All Transactions</h2>
                    <a href="Transactions.php">View all</a>
                </header>
                <?php if ($recent_transactions): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Client</th><th>Final Price</th><th>Commission</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($recent_transactions as $transaction): ?>
                                    <tr>
                                        <td><?= htmlspecialchars(trim($transaction['c_first_name'] . ' ' . $transaction['c_last_name'])) ?></td>
                                        <td><?= peso($transaction['final_price']) ?></td>
                                        <td><?= number_format((float) $transaction['commission_rate'], 2) ?>%</td>
                                        <td><span class="status"><?= htmlspecialchars($transaction['deal_status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">No transactions found.</div>
                <?php endif; ?>
            </article>
        </section>
    </main>
</body>
</html>
