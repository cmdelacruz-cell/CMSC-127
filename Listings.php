<?php
    session_start();

    $agent_id = (
        isset($_SESSION['user_id'])
        && ($_SESSION['account_type'] ?? '') === 'agent'
    ) ? (int) $_SESSION['user_id'] : 0;
    $can_add_listing = $agent_id > 0;
    $is_client = ($_SESSION['account_type'] ?? '') === 'client';
    $allowed_return_pages = [
        'index.php',
        'client_dashboard.php',
        'agent_dashboard.php',
        'Listings.php'
    ];
    $return_page = in_array($_GET['return'] ?? '', $allowed_return_pages, true)
        ? $_GET['return']
        : 'Listings.php';

    $conn = new mysqli('127.0.0.1', 'root', '', 'realestate_db');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $search_term = trim($_GET['q'] ?? '');
    $sql = "SELECT listings.*, property_info.*
            FROM listings
            INNER JOIN property_info
              ON listings.property_id = property_info.property_id";

    if ($search_term !== '') {
        $sql .= " WHERE
                    listings.listing_id LIKE ?
                    OR listings.property_id LIKE ?
                    OR property_info.property_type LIKE ?
                    OR property_info.city LIKE ?
                    OR property_info.postal_code LIKE ?
                    OR property_info.street_number LIKE ?
                    OR listings.listing_type LIKE ?";
    }

    $sql .= " ORDER BY listings.listing_id DESC";

    if ($search_term !== '') {
        $search_stmt = $conn->prepare($sql);
        $search_value = '%' . $search_term . '%';
        $search_stmt->bind_param(
            "sssssss",
            $search_value,
            $search_value,
            $search_value,
            $search_value,
            $search_value,
            $search_value,
            $search_value
        );
        $search_stmt->execute();
        $result = $search_stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }

    $agents = [];
    $agent_result = $conn->query(
        "SELECT agent_id, a_first_name, a_last_name
         FROM agent
         ORDER BY a_first_name, a_last_name"
    );
    if ($agent_result) {
        $agents = $agent_result->fetch_all(MYSQLI_ASSOC);
        $agent_result->free();
    }

    $message = "";
    $listing_success = '';
    if (!empty($_SESSION['listing_success'])) {
        $listing_success = $_SESSION['listing_success'];
        unset($_SESSION['listing_success']);
    }

    if (isset($_POST['submit_listing']) && !$can_add_listing) {
        $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Please log in as an agent before adding a listing.</p>";
    } elseif (isset($_POST['submit_listing'])) {
        $selected_agent_id = (int) ($_POST['agent_id'] ?? 0);
        $agent_exists = false;

        if ($selected_agent_id > 0) {
            $agent_check = $conn->prepare(
                "SELECT agent_id FROM agent WHERE agent_id = ? LIMIT 1"
            );
            $agent_check->bind_param("i", $selected_agent_id);
            $agent_check->execute();
            $agent_check->store_result();
            $agent_exists = $agent_check->num_rows > 0;
            $agent_check->close();
        }

        if (!$agent_exists) {
            $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Please select a valid agent.</p>";
        } else {
        $property_type = trim($_POST['property_type'] ?? '');
        $listing_type = trim($_POST['listing_type'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $street_number = trim($_POST['street_number'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $postal_code = trim($_POST['postal_code'] ?? '');
        $size = (float) ($_POST['size'] ?? 0);
        $availability = trim($_POST['availability'] ?? '');
        $year_built = (int) ($_POST['year_built'] ?? 0);
        $image_path = null;
        $upload_error = '';

        $property_types = ['Residential', 'Commercial', 'Industrial', 'Land / Agricultural'];

        if (!in_array($property_type, $property_types, true) || !in_array($listing_type, ['For Sale', 'For Rent', 'For Lease'], true) || $city === ''
            || $street_number === '' || $price <= 0 || $postal_code === ''
            || $size <= 0 || !in_array($availability, ['Occupied', 'Non-Occupied'], true) || $year_built <= 0
        ) {
            $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Please complete every listing field with valid values.</p>";
        } else {
            if (!isset($_FILES['property_image']) || $_FILES['property_image']['error'] !== UPLOAD_ERR_OK) {
                $upload_error = 'Please select an image to upload.';
            } else {
                $uploaded_file = $_FILES['property_image'];
                $allowed_types = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp'
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime_type = $finfo->file($uploaded_file['tmp_name']);

                if (!isset($allowed_types[$mime_type])) {
                    $upload_error = 'Only JPG, PNG, GIF, and WebP images are allowed.';
                } elseif ($uploaded_file['size'] > 5 * 1024 * 1024) {
                    $upload_error = 'The image must be 5 MB or smaller.';
                } else {
                    $upload_dir = __DIR__ . '/Assets/uploads';
                    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                        $upload_error = 'Unable to create the image upload directory.';
                    } else {
                        $filename = 'property_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $allowed_types[$mime_type];
                        $destination = $upload_dir . '/' . $filename;

                        if (!move_uploaded_file($uploaded_file['tmp_name'], $destination)) {
                            $upload_error = 'Unable to save the uploaded image.';
                        } else {
                            $image_path = 'Assets/uploads/' . $filename;
                        }
                    }
                }
            }

            if ($upload_error !== '') {
                $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>"
                    . htmlspecialchars($upload_error)
                    . "</p>";
            } else {
            $conn->begin_transaction();

            $property_stmt = $conn->prepare(
                "INSERT INTO property_info
                    (property_type, price, agent_id, size, postal_code,
                     city, street_number, availability, year_built, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $property_stmt->bind_param(
                "sdidssssis",
                $property_type,
                $price,
                $selected_agent_id,
                $size,
                $postal_code,
                $city,
                $street_number,
                $availability,
                $year_built,
                $image_path
            );

            if (!$property_stmt->execute()) {
                $conn->rollback();
                $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error saving property: " . htmlspecialchars($property_stmt->error) . "</p>";
            } else {
                $property_id = $conn->insert_id;
                $property_stmt->close();

                $listing_stmt = $conn->prepare(
                    "INSERT INTO listings (agent_id, property_id, listing_type)
                     VALUES (?, ?, ?)"
                );
                $listing_stmt->bind_param("iis", $selected_agent_id, $property_id, $listing_type);

                if ($listing_stmt->execute()) {
                    $conn->commit();
                    $listing_stmt->close();
                    $message = "<p style='color: #86efac; margin-bottom: 1rem;'>Listing added successfully!</p>";

                    $result = $conn->query($sql);
                } else {
                    $conn->rollback();
                    $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error saving listing: " . htmlspecialchars($listing_stmt->error) . "</p>";
                    $listing_stmt->close();
                }
            }
        }
        }
        }
    }
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Listings - BALAY</title>
        <style>
            :root{
                --bg: #f7f8f9;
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

            body{
                background: #f7f8f9;
                color: var(--text);
                min-height: 100vh;
                line-height: 1.5;
                font-family: 'Geneva', -apple-system, Verdana, Geneva, Tahoma, sans-serif;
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

            .pill {
                display: inline-block;
                padding: 0.3rem 0.85rem;
                border-radius: 999px;
                background: var(--accent-soft);
                border: 1px solid rgba(15, 12, 12, 0.35);
                color: #000000;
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
                margin-bottom: 1rem;
            }

            .form-row3 {
                display: grid;
                grid-template-columns: 1fr 1fr 1fr;
                gap: 1rem;
                align-items: center;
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
            .rectangle{
                display: flex;
                background-color:  color-mix(in hsl shorter hue, rebeccapurple 25%, black 75%);
                align-self:center;
                margin: 20px auto;
                max-width: 850px;
                border: 0.5px solid color-mix(in hsl shorter hue, thistle 30%, black 70%);; 
                border-radius: 15px;
                overflow: hidden;
            }
            .listings {
                max-width: 850px;
                margin: 2.5rem auto;
                padding: 0 1.5rem;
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

            .btn-secondary {
                width: 100%;
                padding: 0.8rem 1.2rem;
                border: none;
                border-radius: 10px;
                background: var(--surface);
                color: #fff;
                font-weight: 600;
                font-size: 0.95rem;
                cursor: pointer;
            }

            .btn-primary:hover {
                background: var(--accent-hover);
            }

            .btn-secondary:hover {
                background: var(--surface-2); 
            }

            .preview{
                width: 40%;
                margin-right: auto;  
                margin-left: 0;
                background-image: url('railingsknoxbuilding.jpg'); /* placeholder */ 
                background-position: center;
                background-size: cover;
            }
            .info{
                width: 60%;
                padding: 15px;
            }
            .property{
                font-weight:bold;
                color: white;
            }
            .details{
                color: gray;
                text-decoration: none;
            }

            .gotoproperty{
                font-weight:bold;
                color: white;
                text-decoration: none;
                background-color: transparent;
                border: 10px;
            }

            .gotoproperty:hover{
                font-weight:bold;
                color: palevioletred;
                text-decoration: none;
                background-color: transparent;
                border: 10px;
            }

            .edit:hover{
                background-color: transparent;
                padding: 0px;
                border: 0px;
                margin: 0px;
                font-style:var(--accent-hover);
            }

            .header-actions {
                display: flex;
                align-items: center;
                gap: 12px;
            }


    </style>
    <link rel="stylesheet" href="css/app.css">
    </head>
    <body>
        <nav class="navbar">
            <a class="brand" href="<?= (($_SESSION['account_type'] ?? '') === 'client') ? 'index.php' : ((($_SESSION['account_type'] ?? '') === 'agent') ? 'agent_dashboard.php' : 'index.php') ?>">
                <span>BALAY</span>
            </a>
            <?php include 'link.php'; ?>
        </nav>

        <main class="listings">
            <h1>Listings</h1>
            <?php if ($listing_success !== ''): ?>
                <p style="margin-bottom: 1rem; padding: 0.8rem 1rem; border: 1px solid rgba(134, 239, 172, 0.35); border-radius: 10px; background: rgba(34, 197, 94, 0.12); color: #86efac; font-weight: 600;" role="status">
                    <?= htmlspecialchars($listing_success) ?>
                </p>
            <?php endif; ?>
            <form action="Listings.php<?= $return_page !== 'Listings.php' ? '?return=' . urlencode($return_page) : '' ?>" method="get" role="search" style="margin: 1rem 0; display: flex; gap: 0.5rem;">
                <input
                    type="search"
                    name="q"
                    value="<?= htmlspecialchars($search_term) ?>"
                    placeholder="Search by location or ID"
                    aria-label="Search listings by location or ID"
                    autocomplete="off"
                    style="flex: 1; min-width: 0; padding: 0.75rem 1rem; border: 1px solid var(--border); border-radius: 8px;"
                >
                <button type="submit" style="padding: 0.75rem 1.25rem; border: 0; border-radius: 8px; background: var(--accent); color: white; cursor: pointer;">Search</button>
            </form>
            <?php if ($search_term !== ''): ?>
                <p style="margin-bottom: 1rem; color: var(--muted);">
                    Results for "<?= htmlspecialchars($search_term) ?>"
                </p>
            <?php endif; ?>
            <?php
            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<div class='rectangle'>";
                    echo "<div class='preview'>";
                    if (!empty($row['image_path'])) {
                        echo "<img src='" . htmlspecialchars($row['image_path']) . "' alt='Property image' style='width:100%; height:100%; object-fit:cover;'>";
                    }
                    echo "</div>";
                    echo "<div class='info'>";
                    echo "<a class='gotoproperty' href='listing-indiv.php?property_id=" . (int) $row['property_id'] . "&return=" . urlencode($return_page) . "'>View details</a>";
                    echo "<h3 class='property'>" . htmlspecialchars($row['property_type']) . " Property, " . htmlspecialchars($row['city']) . ", St. " . htmlspecialchars($row['street_number']) . "</h3>";
                    echo "<p class='details'>Listing ID: " . htmlspecialchars($row['listing_id']) . "</p>";
                    echo "<p class='details'>Agent ID: " . htmlspecialchars($row['agent_id']) . "</p>";
                    echo "<p class='details'>Property ID: " . htmlspecialchars($row['property_id']) . "</p>";
                    echo "<p class='details'>Listing Type: " . htmlspecialchars($row['listing_type']) . "</p>";
                    echo "</div>";
                    echo "</div>";
                }
            } else {
                echo "<div class='card'><p>No listings found.</p></div>";
            }
            ?>

            <?php if (!$is_client): ?>
                <span class="pill">Offer someone's next home</span>
                <h1>List an Offer</h1>

                <?php if ($can_add_listing): ?>
                <div class="grid">
                    <section class="card">
                    <?php echo $message; ?>
                    <h2>Add New Listing</h2>
                    <form method="POST" action="Listings.php" enctype="multipart/form-data">
                        <div class="form-row">
                            <div>
                            <label for="propertytype">Property Type</label>
                            <select id="propertytype" name="property_type" required>
                                <option value="">Select property type</option>
                                <?php foreach (['Residential', 'Commercial', 'Industrial', 'Land / Agricultural'] as $property_type_option): ?>
                                    <option value="<?= htmlspecialchars($property_type_option) ?>"
                                        <?= (($_POST['property_type'] ?? '') === $property_type_option) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($property_type_option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                            <div>
                            <label for="listingtype">Listing Type</label>
                            <select id="listingtype" name="listing_type" required>
                                <option value="">Select listing type</option>
                                <option value="For Sale">For Sale</option>
                                <option value="For Rent">For Rent</option>
                                <option value="For Lease">For Lease</option>
                            </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div>
                            <label for="agentSelect">Agent</label>
                            <select id="agentSelect" name="agent_id" required>
                                <option value="">Select agent</option>
                                <?php foreach ($agents as $agent): ?>
                                    <?php
                                    $agent_name = trim($agent['a_first_name'] . ' ' . $agent['a_last_name']);
                                    $selected = ((int) $agent['agent_id'] === $agent_id) ? 'selected' : '';
                                    ?>
                                    <option value="<?= (int) $agent['agent_id'] ?>" <?= $selected ?>>
                                        <?= htmlspecialchars($agent_name) ?> (ID: <?= (int) $agent['agent_id'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                            <div>
                            <label for="propertyImage">Property Image</label>
                            <input id="propertyImage" name="property_image" type="file"
                                accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp" required />
                            </div>
                        </div>

                        <div class="form-row3">
                            <div class="field">
                            <label for="cityInput">City</label>
                            <input id="cityInput" name="city" type="text" required />
                            </div>
                            <div class="field">
                            <label for="streetnum">Postal Code</label>
                            <input id="postalInput" name="postal_code" type="text" required />
                            </div>
                            <div class="field">
                            <label for="streetnum">Street Number</label>
                            <input id="streetnum" name="street_number" type="text" required />
                            </div>
                        </div>

                        <div class="form-row">
                            <div>
                            <label for="yearbuilt">Year Built</label>
                            <input id="yearbuilt" name="year_built" type="text" required />
                            </div>
                            <div>
                            <label for="sizeInpput">Size</label>
                            <input id="sizeInput" name="size" type="text" required />
                            </div>
                        </div>

                        <div class="field">
                            <label for="priceInput">Price</label>
                            <input id="priceInput" name="price" type="text" required />
                        </div>

                        <div class="field">
                            <label for="availInput">Availability</label>
                            <select id="availInput" name="availability" required>
                                <option value="">Select availability</option>
                                <option value="Occupied">Occupied</option>
                                <option value="Non-Occupied">Non-Occupied</option>
                            </select>
                        </div>

        

                        <button class="btn-primary" type="submit" name="submit_listing">Add New Listing</button>
                    </form>
                </section>
            </div>
                <?php else: ?>
                <div class="grid">
                    <section class="card">
                        <?php echo $message ?: "<p>Please <a href='loginpage.php' style='color: #e11d48;'>log in as an agent</a> to add a listing.</p>"; ?>
                    </section>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </body>
</html>
