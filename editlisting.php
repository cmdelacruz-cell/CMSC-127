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
            WHERE listings.property_id = ? AND listings.agent_id = ?;";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $list_id, $agent_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $speclist = $result->fetch_assoc();
    if (!$speclist) {
        die('Listing not found or access denied.');
    }
    $message = "";

    if (isset($_POST['update_listing'])) {
        $property_type   = $_POST['property_type'];
        $listing_type = $_POST['listing_type'];
        $city    = $_POST['city'];
        $street_number    = $_POST['street_number'];
        $price = $_POST['price'];
        $postal_code = $_POST['postal_code'];
        $size = $_POST['size'];
        $availability = $_POST['availability'];
        $year_built = $_POST['year_built'];

        $listing_stmt = $conn->prepare(
            "UPDATE listings SET listing_type = ?
             WHERE property_id = ? AND agent_id = ?"
        );
        $listing_stmt->bind_param("sii", $listing_type, $list_id, $agent_id);

        $property_stmt = $conn->prepare(
            "UPDATE property_info
             SET property_type = ?, city = ?, street_number = ?, price = ?,
                 size = ?, postal_code = ?, availability = ?, year_built = ?
             WHERE property_id = ? AND agent_id = ?"
        );
        $property_stmt->bind_param(
            "sssddssiii",
            $property_type,
            $city,
            $street_number,
            $price,
            $size,
            $postal_code,
            $availability,
            $year_built,
            $list_id,
            $agent_id
        );

        if ($listing_stmt->execute() && $property_stmt->execute()) {
            $message = "<p style='color: #86efac; margin-bottom: 1rem;'>Listing updated successfully!</p>";
        } else {
            $error = $listing_stmt->error ?: $property_stmt->error;
            $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error saving listing: " . htmlspecialchars($error) . "</p>";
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
                    <form method="POST" action="editlisting.php">
                        <div>
                        <div class="form-row">
                            <div>
                            <label for="propertytype">Property Type</label>
                            <input id="propertytype" name="property_type" type="text" value= "<?= htmlspecialchars($speclist['property_type']?? ''); ?>" />
                            </div>
                            <div>
                            <label for="listingtype">Listing Type</label>
                            <input id="listingtype" name="listing_type" type="text" value= "<?= htmlspecialchars($speclist['listing_type']?? ''); ?>" />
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
                            <input id="availINput" name="availability" type="text" value= "<?= htmlspecialchars($speclist['availability'] ?? '') ?>" />
                        </div>

                        <button class="btn-primary" type="submit" name="update_listing">Update Listing</button>
                        <button class="btn-secondary" type="button" onclick="window.location.href='listing-indiv.php?property_id=<?= $list_id ?>';">Cancel Edit</button>
                        </div>
                    </form>
                </section>
            </div> 
        </main>
    </body>
</html>
