<?php
    $conn = new mysqli('127.0.0.1', 'root', '', 'realestate_db');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $list_id = isset($_GET['property_id']) ? (int)$_GET['property_id'] :0;
    $sql = "SELECT listings.*, property_info.* FROM listings LEFT JOIN property_info ON listings.property_id = property_info.property_id WHERE listings.property_id = ?;";   
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $list_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $speclist = $result->fetch_assoc();

    $message = "";

    if (isset($_POST['submit_listing'])) {
        $property_type   = $_POST['property_type'];
        $listing_type = $_POST['listing_type'];
        $city    = $_POST['city'];
        $street_number    = $_POST['street_number'];
        $price = $_POST['price'];
        $postal_code = $_POST['postal_code'];
        $size = $_POST['size'];
        $availability = $_POST['availability'];
        $year_built = $_POST['year_built'];

        $stmt = $conn->prepare("INSERT INTO listings(listing_type) VALUES (?)");
        $stmt->bind_param("s", $listing_type);

        $stmt = $conn->prepare("INSERT INTO property_info(property_type, city, street_number, price, size, postal_code, availability, year_built) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiiiisi", $property_type, $city, $street_number, $price, $size, $postal_code, $availability, $year_built);

        if ($stmt->execute()) {
            $message = "<p style='color: #86efac; margin-bottom: 1rem;'>Viewing appointment requested successfully!</p>";
        } else {
            $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error saving viewing: " . htmlspecialchars($stmt->error) . "</p>";
        }
    }
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Listings - Balay</title>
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
                --accent-softblue: rgba(18, 78, 190, 0.16);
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

            .redpill {
                display: inline-block;
                padding: 0.3rem 0.85rem;
                border-radius: 999px;
                background: var(--accent-soft);
                border: 1px solid rgba(225, 29, 72, 0.35);
                color: #fda4af;
                font-size: 0.8rem;
                margin-bottom: 0.75rem;
            }

            .bluepill {
                display: inline-block;
                padding: 0.3rem 0.85rem;
                border-radius: 999px;
                background: var(--accent-softblue);
                border: 1px solid lightskyblue;
                color: #a4cffd;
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
                flex-direction: column;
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
                display: flex;
                flex-direction: column-reverse;
                height: 450px;
                margin-top: 0;
                padding: 1rem;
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
            }

            .edit{
                background-color: white;
                border: 10px;
            }

            .edit:hover{
                background-color: transparent;
                padding: 0px;
                border: 0px;
                margin: 0px;
                font-style:var(--accent-hover);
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

            a{
                text-decoration: none;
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
            <li><a class="active" href="listing.php">Listing</a></li>
            <li><a href="Viewing.php">Viewing</a></li>
            <li><a href="profile.php">Profile</a></li>
            </ul>
        </nav>

        <main class="listings">
            <h2><a class="gotoproperty" href="listings.php">Back to Listings</a></h2>
            <?php
                echo "<div class='rectangle'>";
                    echo "<div class='preview'>";
                        echo "<h3 class='property'>" . htmlspecialchars($speclist['property_type']) . " Property, " . htmlspecialchars($speclist['city']) . ", St. " . htmlspecialchars($speclist['street_number']) . "</h3>";
                    echo "</div>";
                    echo "<div class='info'>";
                        echo "<p class='details'>Listing ID: " . htmlspecialchars($speclist['listing_id']) . "</p>";
                        echo "<p class='details'>Agent ID: " . htmlspecialchars($speclist['agent_id']) . "</p>";
                        echo "<p class='details'>Property ID: " . htmlspecialchars($speclist['property_id']) . "</p>";
                        echo "<p class='details'>Listing Type: " . htmlspecialchars($speclist['listing_type']) . "</p>";
                    echo "</div>";
                echo "</div>";
            ?>

            <span class="redpill"><a class="nav-links"href="editlisting.php">Edit Listing</a></span>
            <span class="redpill"><a class="nav-links"href="deletelisting.php">Delete Listing</a></span>
            
