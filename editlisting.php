<?php
    session_start();
    if (!isset($_SESSION['user_id']) || ($_SESSION['account_type'] ?? '') !== 'agent') {
        header('Location: loginpage.php');
        exit();
    }
    $agent_id = (int) $_SESSION['user_id'];

    $conn = new mysqli('127.0.0.1', 'root', '', 'realestate_db');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $list_id = isset($_GET['property_id']) ? (int)$_GET['property_id'] :0;
    $sql = "SELECT listings.*, property_info.*
            FROM listings
            INNER JOIN property_info
              ON listings.property_id = property_info.property_id
            WHERE listings.property_id = ?;";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $list_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $speclist = $result->fetch_assoc();
    if (!$speclist) {
        die('Listing not found or access denied.');
    }
    $message = "";

    if (isset($_POST['update_listing'])) {
        $property_type = trim($_POST['property_type'] ?? '');
        $listing_type = trim($_POST['listing_type'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $street_number = trim($_POST['street_number'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $postal_code = trim($_POST['postal_code'] ?? '');
        $size = (float) ($_POST['size'] ?? 0);
        $availability = trim($_POST['availability'] ?? '');
        $year_built = (int) ($_POST['year_built'] ?? 0);
        $property_types = ['Residential', 'Commercial', 'Industrial', 'Land / Agricultural'];
        $listing_types = ['For Sale', 'For Rent', 'For Lease'];

        if (!in_array($property_type, $property_types, true)
            || !in_array($listing_type, $listing_types, true)
            || $city === '' || $street_number === '' || $price <= 0
            || $postal_code === '' || $size <= 0
            || !in_array($availability, ['Occupied', 'Non-Occupied'], true)
            || $year_built <= 0
        ) {
            $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Please complete every listing field with valid values.</p>";
        } else {
            $image_path = $speclist['image_path'] ?? null;

            if (isset($_FILES['property_image']) && $_FILES['property_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['property_image']['error'] !== UPLOAD_ERR_OK) {
                    $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Unable to upload the property image.</p>";
                } else {
                    $allowed_types = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp'
                    ];
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime_type = $finfo->file($_FILES['property_image']['tmp_name']);

                    if (!isset($allowed_types[$mime_type])) {
                        $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Only JPG, PNG, GIF, and WebP images are allowed.</p>";
                    } elseif ($_FILES['property_image']['size'] > 5 * 1024 * 1024) {
                        $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>The image must be 5 MB or smaller.</p>";
                    } else {
                        $upload_dir = __DIR__ . '/Assets/uploads';
                        if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                            $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Unable to create the image upload directory.</p>";
                        } else {
                            $filename = 'property_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $allowed_types[$mime_type];
                            $destination = $upload_dir . '/' . $filename;
                            if (move_uploaded_file($_FILES['property_image']['tmp_name'], $destination)) {
                                $image_path = 'Assets/uploads/' . $filename;
                            } else {
                                $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Unable to save the uploaded image.</p>";
                            }
                        }
                    }
                }
            }

            if ($message === '') {
                $listing_stmt = $conn->prepare(
                    "UPDATE listings SET listing_type = ?
                     WHERE property_id = ?"
                );
                $listing_stmt->bind_param("si", $listing_type, $list_id);

                $property_stmt = $conn->prepare(
                    "UPDATE property_info
                     SET property_type = ?, city = ?, street_number = ?, price = ?,
                         size = ?, postal_code = ?, availability = ?, year_built = ?, image_path = ?
                     WHERE property_id = ?"
                );
                $property_stmt->bind_param(
                    "sssddssisi",
                    $property_type,
                    $city,
                    $street_number,
                    $price,
                    $size,
                    $postal_code,
                    $availability,
                    $year_built,
                    $image_path,
                    $list_id
                );

                if ($listing_stmt->execute() && $property_stmt->execute()) {
                    $_SESSION['listing_success'] = 'Listing updated successfully!';
                    header('Location: listing-indiv.php?property_id=' . $list_id);
                    exit();
                } else {
                    $error = $listing_stmt->error ?: $property_stmt->error;
                    $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error saving listing: " . htmlspecialchars($error) . "</p>";
                }
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Listings - BALAY</title>
        <style>
            :root{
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

            body{
                background: radial-gradient(circle at 50% 0%, #24111a 0%, var(--bg) 55%);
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
                border: 1px solid rgba(255, 255, 255, 0.18);
                border-radius: 10px;
                background: transparent;
                color: #fff;
                font-weight: 600;
                font-size: 0.95rem;
                cursor: pointer;
                text-align: center;
                text-decoration: none;
            }

            .btn-primary:hover {
                background: var(--accent-hover);
            }

            .btn-secondary:hover {
                background: rgba(255, 255, 255, 0.08);
            }

            .button-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
                margin-top: 0.5rem;
            }

            .image-preview {
                width: 100%;
                max-height: 220px;
                margin-bottom: 0.75rem;
                border: 1px solid var(--border);
                border-radius: 10px;
                object-fit: cover;
            }

            @media (max-width: 720px) {
                .form-row,
                .form-row3,
                .button-row {
                    grid-template-columns: 1fr;
                }
            }

            .preview{
                width: 40%;
                margin-right: auto;  
                margin-left: 0;
                background-image: url('railingsknoxbuilding.jpg'); /* placeholder */ 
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
        </style>
        <link rel="stylesheet" href="app.css">
    </head>
    <body>
        <nav class="navbar">
            <a class="brand" href="<?= (($_SESSION['account_type'] ?? '') === 'client') ? 'client_dashboard.php' : ((($_SESSION['account_type'] ?? '') === 'agent') ? 'agent_dashboard.php' : 'index.php') ?>">BALAY</a>
            <?php include 'link.php'; ?>
        </nav>

        <main class="listings">
        <h1 class="title">Edit Listing</h1>

        <div class="grid">
            <section class="card">
                <?php echo $message; ?>
                    <h2 class="title">Add Changes</h2>
                    <form method="POST" action="editlisting.php?property_id=<?= $list_id ?>" enctype="multipart/form-data">
                        <div class="form-row">
                            <div>
                            <label for="propertytype">Property Type</label>
                            <select id="propertytype" name="property_type" required>
                                <?php foreach (['Residential', 'Commercial', 'Industrial', 'Land / Agricultural'] as $property_type_option): ?>
                                    <option value="<?= htmlspecialchars($property_type_option) ?>"
                                        <?= ($speclist['property_type'] ?? '') === $property_type_option ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($property_type_option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                            <div>
                            <label for="listingtype">Listing Type</label>
                            <select id="listingtype" name="listing_type" required>
                                <?php foreach (['For Sale', 'For Rent', 'For Lease'] as $listing_type_option): ?>
                                    <option value="<?= htmlspecialchars($listing_type_option) ?>"
                                        <?= ($speclist['listing_type'] ?? '') === $listing_type_option ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($listing_type_option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                            </div>
                        </div>

                        <div class="form-row3">
                            <div class="field">
                            <label for="cityInput">City</label>
                            <input id="cityInput" name="city" type="text" value= "<?= htmlspecialchars($speclist['city']?? ''); ?>" />
                            </div>
                            <div class="field">
                            <label for="streetnum">Postal Code</label>
                            <input id="postalInput" name="postal_code" type="text" value= "<?= htmlspecialchars($speclist['postal_code']?? ''); ?>" />
                            </div>
                            <div class="field">
                            <label for="streetnum">Street Number</label>
                            <input id="streetnum" name="street_number" type="text" value= "<?= htmlspecialchars($speclist['street_number']?? ''); ?>" />
                            </div>
                        </div>

                        <div class="form-row">
                            <div>
                            <label for="yearbuilt">Year Built</label>
                            <input id="yearbuilt" name="year_built" type="text" value= "<?= htmlspecialchars($speclist['year_built']?? ''); ?>" />
                            </div>
                            <div>
                            <label for="sizeInpput">Size</label>
                            <input id="sizeInput" name="size" type="text" value= "<?= htmlspecialchars($speclist['size'] ?? ''); ?>" />
                            </div>
                        </div>

                        <div class="field">
                            <label for="priceInput">Price</label>
                            <input id="priceInput" name="price" type="text" value= "<?= htmlspecialchars($speclist['price'] ?? ''); ?>" />
                        </div>

                        <div class="field">
                            <label for="availInput">Availability</label>
                            <select id="availInput" name="availability" required>
                                <?php foreach (['Occupied', 'Non-Occupied'] as $availability_option): ?>
                                    <option value="<?= htmlspecialchars($availability_option) ?>"
                                        <?= ($speclist['availability'] ?? '') === $availability_option ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($availability_option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="propertyImage">Property Image</label>
                            <?php if (!empty($speclist['image_path'])): ?>
                                <img class="image-preview" src="<?= htmlspecialchars($speclist['image_path']) ?>" alt="Current property image">
                            <?php endif; ?>
                            <input id="propertyImage" name="property_image" type="file"
                                accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp">
                        </div>

                        <div class="button-row">
                            <button class="btn-primary" type="submit" name="update_listing">Update Listing</button>
                            <a class="btn-secondary" href="listing-indiv.php?property_id=<?= $list_id ?>">Cancel Edit</a>
                        </div>
                    </form>
                </section>
            </div> 
        </main>
    </body>
</html>
