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

$client_id = (int) $_SESSION['user_id'];

$client_stmt = $conn->prepare(
    'SELECT c_first_name, c_last_name
     FROM client
     WHERE client_id = ?
     LIMIT 1'
);
$client_stmt->bind_param('i', $client_id);
$client_stmt->execute();
$client = $client_stmt->get_result()->fetch_assoc();
$client_stmt->close();

$client_name = $client
    ? trim($client['c_first_name'] . ' ' . $client['c_last_name'])
    : 'Client';

$viewing_message = '';
$viewing_error = '';

if (!empty($_SESSION['viewing_message']) || !empty($_SESSION['viewing_error'])) {
    $viewing_message = $_SESSION['viewing_message'] ?? '';
    $viewing_error = $_SESSION['viewing_error'] ?? '';
    unset($_SESSION['viewing_message'], $_SESSION['viewing_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_viewing'])) {
    $listing_id = (int) ($_POST['listing_id'] ?? 0);
    $scheduled_at = trim($_POST['scheduled_at'] ?? '');

    if ($listing_id <= 0 || $scheduled_at === '') {
        $viewing_error = 'Please select a valid listing and schedule.';
        $_SESSION['viewing_error'] = $viewing_error;
    } else {
        $listing_stmt = $conn->prepare(
            'SELECT l.agent_id, p.city, p.street_number
             FROM listings l
             INNER JOIN property_info p ON p.property_id = l.property_id
             WHERE l.listing_id = ?
             LIMIT 1'
        );
        $listing_stmt->bind_param('i', $listing_id);
        $listing_stmt->execute();
        $listing_row = $listing_stmt->get_result()->fetch_assoc();
        $listing_stmt->close();

        if (!$listing_row) {
            $viewing_error = 'The selected listing could not be found.';
            $_SESSION['viewing_error'] = $viewing_error;
        } else {
            $agent_id = (int) $listing_row['agent_id'];
            $scheduled_at = str_replace('T', ' ', $scheduled_at);
            $status = 'Pending';

            $scheduled_timestamp = strtotime($scheduled_at);

            if ($scheduled_timestamp === false || $scheduled_timestamp <= time()) {
                $viewing_error = 'The viewing schedule must be in the future.';
                $_SESSION['viewing_error'] = $viewing_error;
            } else {
                $conflict_stmt = $conn->prepare(
                    'SELECT v.viewing_id
                     FROM viewings v
                     INNER JOIN listings l ON l.listing_id = v.listing_id
                     INNER JOIN property_info p ON p.property_id = l.property_id
                     WHERE DATE_FORMAT(v.scheduled_at, "%Y-%m-%d %H:%i") =
                           DATE_FORMAT(?, "%Y-%m-%d %H:%i")
                       AND v.agent_id = ?
                       AND p.city = ?
                       AND p.street_number = ?
                     LIMIT 1'
                );
                $city = $listing_row['city'];
                $street_number = $listing_row['street_number'];
                $conflict_stmt->bind_param(
                    'siss',
                    $scheduled_at,
                    $agent_id,
                    $city,
                    $street_number
                );
                $conflict_stmt->execute();
                $conflict_stmt->store_result();

                if ($conflict_stmt->num_rows > 0) {
                    $viewing_error = 'This date, time, place, and agent is already scheduled.';
                    $_SESSION['viewing_error'] = $viewing_error;
                }
                $conflict_stmt->close();
            }

            if ($viewing_error === '') {
                $insert_stmt = $conn->prepare(
                    'INSERT INTO viewings
                        (listing_id, agent_id, client_id, scheduled_at, status)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $insert_stmt->bind_param(
                    'iiiss',
                    $listing_id,
                    $agent_id,
                    $client_id,
                    $scheduled_at,
                    $status
                );

                if ($insert_stmt->execute()) {
                    $viewing_message = 'Viewing scheduled successfully.';
                    $_SESSION['viewing_message'] = $viewing_message;
                } else {
                    error_log('Viewing schedule failed: ' . $insert_stmt->error);
                    $viewing_error = 'Unable to schedule the viewing.';
                    $_SESSION['viewing_error'] = $viewing_error;
                }
                $insert_stmt->close();
            }
        }
    }

}

$city = trim($_GET['city'] ?? '');
$property_type = trim($_GET['property_type'] ?? '');
$availability = trim($_GET['availability'] ?? '');
$listing_type = trim($_GET['listing_type'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

$sql = 'SELECT l.listing_id, l.listing_type,
               p.property_id, p.property_type, p.price, p.size,
               p.city, p.street_number, p.availability,
               p.year_built, p.image_path
        FROM listings l
        INNER JOIN property_info p ON p.property_id = l.property_id
        WHERE 1 = 1';
$params = [];
$types = '';

if ($city !== '') {
    $sql .= ' AND p.city LIKE ?';
    $params[] = '%' . $city . '%';
    $types .= 's';
}

if ($property_type !== '') {
    $sql .= ' AND p.property_type = ?';
    $params[] = $property_type;
    $types .= 's';
}

if ($availability !== '') {
    $sql .= ' AND p.availability = ?';
    $params[] = $availability;
    $types .= 's';
}

if ($listing_type !== '') {
    $sql .= ' AND l.listing_type = ?';
    $params[] = $listing_type;
    $types .= 's';
}

if ($sort === 'price_low') {
    $sql .= ' ORDER BY p.price ASC';
} elseif ($sort === 'price_high') {
    $sql .= ' ORDER BY p.price DESC';
} else {
    $sql .= ' ORDER BY l.listing_id DESC';
}

$listing_stmt = $conn->prepare($sql);
if ($params) {
    $listing_stmt->bind_param($types, ...$params);
}
$listing_stmt->execute();
$listings = $listing_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$listing_stmt->close();

$property_types = [];
$property_type_result = $conn->query(
    'SELECT DISTINCT property_type
     FROM property_info
     WHERE property_type IS NOT NULL
       AND property_type <> ""
     ORDER BY property_type'
);
if ($property_type_result) {
    $property_types = $property_type_result->fetch_all(MYSQLI_ASSOC);
}

function formatPeso($amount) {
    return '₱' . number_format((float) $amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard - BALAY</title>
    <link rel="stylesheet" href="css/app.css">
    <style>
        body {
            background: #f7f8f9 !important;
        }

        .client-navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 72px;
            padding: 0 28px;
            background: #fff !important;
            border-bottom: 1px solid #ebeef1;
        }

        .client-navbar .brand {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #20242a !important;
            font-size: 1.12rem;
        }

        .client-navbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .client-navbar-actions a {
            color: #55606a;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 700;
        }

        .client-navbar-actions .profile-link {
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border: 1px solid #e2e6ea;
            border-radius: 50%;
            background: #f4eee3;
            color: #6f5a42;
        }

        .dashboard-main {
            max-width: 1160px;
            margin: 0 auto;
            padding: 30px 24px 48px;
        }

        .filter-bar {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr)) auto;
            align-items: end;
            gap: 10px;
            margin-bottom: 22px;
        }

        .filter-field {
            position: relative;
        }

        .filter-field label {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
        }

        .filter-field input,
        .filter-field select {
            height: 48px;
            width: 100%;
            padding: 0 15px;
            border: 1px solid #e4e7ea !important;
            border-radius: 999px;
            background: #fff !important;
            color: #3f4650 !important;
            font-size: 0.86rem;
            box-shadow: 0 4px 12px rgba(31, 35, 40, 0.025);
        }

        .filter-submit {
            height: 48px;
            padding: 0 18px;
            border: 0 !important;
            border-radius: 999px;
            background: #8b7355 !important;
            color: #fff !important;
            cursor: pointer;
            font-weight: 700;
        }

        .filter-submit:hover {
            background: #6f5a42 !important;
        }

        .quick-filters {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
        }

        .quick-filters a {
            padding: 7px 12px;
            border: 1px solid #e2e5e8;
            border-radius: 999px;
            background: #fff;
            color: #626a73;
            text-decoration: none;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .quick-filters a.active {
            background: #8b7355;
            border-color: #8b7355;
            color: #fff;
        }

        .advertisement-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin: 30px 0 16px;
        }

        .advertisement-header h1 {
            margin: 0 0 3px;
            color: #20242a !important;
            font-size: 1.45rem;
        }

        .advertisement-header p {
            color: #8a9299 !important;
            font-size: 0.78rem;
        }

        .sort-control {
            height: 40px;
            padding: 0 12px;
            border: 1px solid #e2e5e8 !important;
            border-radius: 999px;
            background: #fff !important;
            color: #626a73 !important;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .property-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .property-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid #e4e7ea;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 7px 18px rgba(31, 35, 40, 0.07);
            text-decoration: none;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .property-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px rgba(31, 35, 40, 0.12);
        }

        .property-image {
            position: relative;
            height: 190px;
            overflow: hidden;
            background:
                linear-gradient(135deg, #d9dee3 0%, #b9c3ca 100%);
        }

        .property-image img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }

        .property-badge {
            position: absolute;
            left: 12px;
            top: 12px;
            padding: 5px 9px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.92);
            color: #4d555d;
            font-size: 0.68rem;
            font-weight: 800;
        }

        .property-content {
            padding: 13px 14px 15px;
        }

        .property-title-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
        }

        .property-title {
            min-width: 0;
            margin: 0;
            overflow: hidden;
            color: #252a30 !important;
            font-size: 0.95rem;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .property-arrow {
            flex: 0 0 auto;
            color: #7a838b;
            font-size: 1rem;
        }

        .property-location {
            margin: 2px 0 8px;
            color: #9aa1a7 !important;
            font-size: 0.72rem;
        }

        .property-meta {
            display: flex;
            gap: 8px;
            margin-bottom: 10px;
            color: #737b82;
            font-size: 0.71rem;
        }

        .property-meta span {
            padding-right: 8px;
            border-right: 1px solid #dde1e4;
        }

        .property-meta span:last-child {
            border-right: 0;
        }

        .property-price {
            color: #252a30;
            font-size: 1.12rem;
            font-weight: 800;
        }

        .property-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .schedule-viewing-btn {
            flex: 1;
            min-height: 38px;
            border: 0;
            border-radius: 999px;
            background: #8b7355;
            color: #fff;
            font-size: 0.78rem;
            font-weight: 800;
            cursor: pointer;
        }

        .schedule-popup {
            border: 0;
            border-radius: 18px;
            padding: 0;
            background: transparent;
            box-shadow: 0 18px 45px rgba(62, 53, 43, 0.25);
            position: fixed;
            inset: 0;
            z-index: 100000;
            width: 100vw;
            height: 100vh;
            max-width: none;
            max-height: none;
            margin: 0;
        }

        .schedule-popup[open] {
            display: grid;
            place-items: center;
        }

        .schedule-popup::backdrop {
            background: rgba(20, 20, 22, 0.58);
        }

        .schedule-result-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 100000;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(20, 20, 22, 0.58);
        }

        .schedule-result-overlay.show {
            display: flex;
        }

        .schedule-popup-form {
            width: min(390px, calc(100vw - 40px));
            padding: 24px;
            border: 1px solid #e8dfd1;
            border-radius: 18px;
            background: #fffdf8;
        }

        .schedule-popup-form h2 {
            margin-bottom: 6px;
            color: #3e352b;
        }

        .schedule-popup-form p {
            margin-bottom: 16px;
            color: #887b6c;
            font-size: 0.82rem;
        }

        .schedule-popup-form input {
            width: 100%;
            height: 44px;
            margin-bottom: 14px;
            padding: 0 12px;
            border: 1px solid #e3d8c7;
            border-radius: 10px;
        }

        .schedule-popup-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .schedule-popup-actions button {
            min-width: 90px;
            height: 38px;
            border: 0;
            border-radius: 999px;
            font-weight: 800;
            cursor: pointer;
        }

        .schedule-popup-cancel {
            background: #eee5d7;
            color: #6f5a42;
        }

        .schedule-popup-submit {
            background: #8b7355;
            color: #fff;
        }

        .viewing-feedback {
            margin: 0 0 16px;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 0.82rem;
        }

        .viewing-feedback.success {
            background: #e5f3e8;
            color: #286638;
        }

        .viewing-feedback.error {
            background: #fce8e6;
            color: #a83232;
        }

        .empty-state {
            grid-column: 1 / -1;
            padding: 50px 20px;
            border: 1px dashed #dfe3e6;
            border-radius: 14px;
            background: #fff;
            color: #7b848c;
            text-align: center;
        }

        @media (max-width: 900px) {
            .filter-bar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .filter-submit {
                grid-column: 1 / -1;
            }

            .property-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 620px) {
            .client-navbar {
                height: auto;
                padding: 14px 16px;
            }

            .dashboard-main {
                padding-inline: 14px;
            }

            .filter-bar,
            .property-grid {
                grid-template-columns: 1fr;
            }

            .quick-filters {
                overflow-x: auto;
            }

            .advertisement-header {
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a class="brand" href="index.php">BALAY</a>
        <?php include 'link.php'; ?>
    </nav>

    <main class="dashboard-main">
        <form class="filter-bar" method="GET" action="client_dashboard.php">
            <div class="filter-field">
                <label for="city">City</label>
                <input id="city" name="city" type="text"
                    value="<?= htmlspecialchars($city) ?>" placeholder="City">
            </div>

            <div class="filter-field">
                <label for="property_type">Property Type</label>
                <select id="property_type" name="property_type">
                    <option value="">Property type</option>
                    <?php foreach ($property_types as $type): ?>
                        <?php $value = $type['property_type']; ?>
                        <option value="<?= htmlspecialchars($value) ?>"
                            <?= $property_type === $value ? 'selected' : '' ?>>
                            <?= htmlspecialchars($value) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="listing_type">Listing Type</label>
                <select id="listing_type" name="listing_type">
                    <option value="">Listing type</option>
                    <?php foreach (['For Sale', 'For Rent', 'For Lease'] as $type): ?>
                        <option value="<?= $type ?>"
                            <?= $listing_type === $type ? 'selected' : '' ?>>
                            <?= $type ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="availability">Availability</label>
                <select id="availability" name="availability">
                    <option value="">Availability</option>
                    <option value="Occupied" <?= $availability === 'Occupied' ? 'selected' : '' ?>>
                        Occupied
                    </option>
                    <option value="Non-Occupied" <?= $availability === 'Non-Occupied' ? 'selected' : '' ?>>
                        Non-Occupied
                    </option>
                </select>
            </div>

            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
            <button type="submit" class="filter-submit">Filter</button>
        </form>

        <div class="quick-filters">
            <a href="client_dashboard.php" class="<?= $listing_type === '' ? 'active' : '' ?>">All</a>
            <a href="client_dashboard.php?listing_type=For+Sale"
                class="<?= $listing_type === 'For Sale' ? 'active' : '' ?>">For Sale</a>
            <a href="client_dashboard.php?listing_type=For+Rent"
                class="<?= $listing_type === 'For Rent' ? 'active' : '' ?>">For Rent</a>
            <a href="client_dashboard.php?listing_type=For+Lease"
                class="<?= $listing_type === 'For Lease' ? 'active' : '' ?>">For Lease</a>
        </div>

        <header class="advertisement-header">
            <div>
                <h1>Property Listings</h1>
                <p>Browse properties and select a listing to view details.</p>
            </div>

            <form method="GET" action="client_dashboard.php">
                <?php if ($city !== ''): ?>
                    <input type="hidden" name="city" value="<?= htmlspecialchars($city) ?>">
                <?php endif; ?>
                <?php if ($property_type !== ''): ?>
                    <input type="hidden" name="property_type" value="<?= htmlspecialchars($property_type) ?>">
                <?php endif; ?>
                <?php if ($listing_type !== ''): ?>
                    <input type="hidden" name="listing_type" value="<?= htmlspecialchars($listing_type) ?>">
                <?php endif; ?>
                <?php if ($availability !== ''): ?>
                    <input type="hidden" name="availability" value="<?= htmlspecialchars($availability) ?>">
                <?php endif; ?>
                <select class="sort-control" name="sort" onchange="this.form.submit()">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Sort by newest</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
                </select>
            </form>
        </header>

        <section class="property-grid">
            <?php if ($viewing_message): ?>
                <div class="viewing-feedback success" style="grid-column: 1 / -1;">
                    <?= htmlspecialchars($viewing_message) ?>
                </div>
            <?php elseif ($viewing_error): ?>
                <div class="viewing-feedback error" style="grid-column: 1 / -1;">
                    <?= htmlspecialchars($viewing_error) ?>
                </div>
            <?php endif; ?>

            <?php if ($listings): ?>
                <?php foreach ($listings as $listing): ?>
                    <div class="property-card">
                        <div class="property-image">
                            <a href="listing-indiv.php?property_id=<?= (int) $listing['property_id'] ?>">
                                <?php if (!empty($listing['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($listing['image_path']) ?>"
                                        alt="<?= htmlspecialchars($listing['property_type']) ?>">
                                <?php endif; ?>
                            </a>
                            <span class="property-badge"><?= htmlspecialchars($listing['listing_type']) ?></span>
                        </div>
                        <div class="property-content">
                            <a href="listing-indiv.php?property_id=<?= (int) $listing['property_id'] ?>"
                                style="text-decoration:none;">
                                <div class="property-title-row">
                                    <h2 class="property-title">
                                        <?= htmlspecialchars($listing['property_type']) ?> in
                                        <?= htmlspecialchars($listing['city']) ?>
                                    </h2>
                                    <span class="property-arrow">↗</span>
                                </div>
                            </a>
                            <p class="property-location">
                                <?= htmlspecialchars($listing['city']) ?>,
                                <?= htmlspecialchars($listing['street_number']) ?>
                            </p>
                            <div class="property-meta">
                                <?php if (!empty($listing['size'])): ?>
                                    <span><?= number_format((float) $listing['size']) ?> sq ft</span>
                                <?php endif; ?>
                                <span><?= htmlspecialchars($listing['year_built']) ?></span>
                                <span><?= htmlspecialchars($listing['availability']) ?></span>
                            </div>
                            <div class="property-price"><?= formatPeso($listing['price']) ?></div>
                            <div class="property-actions">
                                <button type="button"
                                    class="schedule-viewing-btn"
                                    data-listing-id="<?= (int) $listing['listing_id'] ?>"
                                    data-property-name="<?= htmlspecialchars($listing['property_type'] . ' in ' . $listing['city']) ?>">
                                    Schedule Viewing
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">No properties match your filters.</div>
            <?php endif; ?>
        </section>
    </main>

    <dialog class="schedule-popup" id="scheduleViewingPopup">
        <form class="schedule-popup-form" method="POST" action="client_dashboard.php">
            <input type="hidden" name="schedule_viewing" value="1">
            <input type="hidden" name="listing_id" id="scheduleListingId">
            <h2>Schedule Viewing</h2>
            <p id="schedulePropertyName">Select a date and time.</p>
            <label for="scheduledAt">Date and time</label>
            <input id="scheduledAt"
                name="scheduled_at"
                type="datetime-local"
                min="<?= date('Y-m-d\TH:i') ?>"
                required>
            <div class="schedule-popup-actions">
                <button type="button"
                    class="schedule-popup-cancel"
                    id="schedulePopupCancel">
                    Cancel
                </button>
                <button type="submit" class="schedule-popup-submit">
                    Schedule
                </button>
            </div>
        </form>
    </dialog>

    <?php if (!empty($viewing_error) || !empty($viewing_message)): ?>
        <div class="schedule-result-overlay show"
            id="viewingResultPopup"
            style="display: flex !important;">
            <div class="schedule-popup-form">
                <h2><?= $viewing_error ? 'Schedule Unavailable' : 'Viewing Scheduled' ?></h2>
                <p>
                    <?= htmlspecialchars($viewing_error ?: $viewing_message) ?>
                </p>
                <div class="schedule-popup-actions">
                    <button type="button"
                        class="schedule-popup-submit"
                        id="viewingResultClose">
                        OK
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>       
        const schedulePopup = document.getElementById('scheduleViewingPopup');
        const viewingResultPopup =
            document.getElementById('viewingResultPopup');
        const viewingResultClose =
            document.getElementById('viewingResultClose');
        const scheduleListingId =
            document.getElementById('scheduleListingId');
        const schedulePropertyName =
            document.getElementById('schedulePropertyName');
        const schedulePopupCancel =
            document.getElementById('schedulePopupCancel');

        // Open schedule viewing popup
        document.querySelectorAll('.schedule-viewing-btn').forEach(button => {
            button.addEventListener('click', function () {
                scheduleListingId.value = this.dataset.listingId;

                schedulePropertyName.textContent =
                    'Schedule viewing for ' + this.dataset.propertyName;

                schedulePopup.showModal();
            });
        });

        // Close schedule popup
        schedulePopupCancel.addEventListener('click', () => {
            schedulePopup.close();
        });

        // Close when clicking outside
        schedulePopup.addEventListener('click', function (event) {
            if (event.target === schedulePopup) {
                schedulePopup.close();
            }
        });

        // Close success/error popup and return to dashboard
        if (viewingResultPopup && viewingResultClose) {

            viewingResultClose.addEventListener('click', function () {
                window.location.href = 'client_dashboard.php';
            });

            viewingResultPopup.addEventListener('click', function (event) {
                if (event.target === viewingResultPopup) {
                    window.location.href = 'client_dashboard.php';
                }
            });
        }

    </script>
</body>
</html>
