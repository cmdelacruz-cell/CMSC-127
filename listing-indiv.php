<?php
    session_start();

    if (
        !isset($_SESSION['user_id'])
        || !in_array($_SESSION['account_type'] ?? '', ['agent', 'client'], true)
    ) {
        header('Location: loginpage.php');
        exit();
    }

    $agent_id = (int) $_SESSION['user_id'];
    $account_type = $_SESSION['account_type'];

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
    if (!empty($_SESSION['listing_success'])) {
        $message = $_SESSION['listing_success'];
        unset($_SESSION['listing_success']);
    }

    $allowed_return_pages = [
        'index.php',
        'client_dashboard.php',
        'agent_dashboard.php',
        'Listings.php'
    ];
    $return_page = in_array($_GET['return'] ?? '', $allowed_return_pages, true)
        ? $_GET['return']
        : (
            $account_type === 'client'
                ? 'client_dashboard.php'
                : ($account_type === 'agent' ? 'agent_dashboard.php' : 'index.php')
        );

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
                --accent-softblue: rgba(18, 78, 190, 0.16);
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

            .redpill {
                display: inline-block;
                padding: 0.3rem 0.85rem;
                border-radius: 999px;
                background: var(--accent-soft);
                border: 1px solid rgba(225, 29, 72, 0.35);
                text-decoration: none;
                font-size: 0.8rem;
                margin-bottom: 0.75rem;
            }

            .redpill a{
                color: #fda4af;
                text-decoration: none;
            }

            .redpill a:hover{
                color: #fdd3d8;
                text-decoration: none;
            }

            .bluepill {
                display: inline-block;
                padding: 0.3rem 0.85rem;
                border-radius: 999px;
                background: var(--accent-softblue);
                border: 1px solid rgba(1, 119, 255, 0.35);
                font-size: 0.8rem;
                margin-bottom: 0.75rem;
            }

            .bluepill a{
                color: #8bc3ff;
                text-decoration: none;
            }

            .bluepill a:hover{
                color: #c3e0ff;
                text-decoration: none;
            }

            .closepill {
                display: inline-block;
                padding: 0.3rem 0.85rem;
                border-radius: 999px;
                background: rgba(255, 255, 255, 0.06);
                border: 1px solid rgba(255, 255, 255, 0.18);
                font-size: 0.8rem;
                margin: 0 0.25rem 0.75rem;
            }

            .closepill a {
                color: #d1d5db;
                text-decoration: none;
            }

            .closepill a:hover {
                color: #ffffff;
                text-decoration: none;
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
                background-image: url('railingsknoxbuilding.jpg');
                -webkit-mask-image: linear-gradient(black, transparent);
                mask-image: linear-gradient (black, transparent);
            }
            .info{
                padding: 15px;
            }
            .property{
                font-weight:bold;
                color: white;
            }

            .details{
                color: gray;
            }

            .success-message {
                margin-bottom: 1rem;
                padding: 0.8rem 1rem;
                border: 1px solid rgba(134, 239, 172, 0.35);
                border-radius: 10px;
                background: rgba(34, 197, 94, 0.12);
                color: #86efac;
                font-weight: 600;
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
            <h1 class="title">Property Details</h1>
            <?php if ($message !== ''): ?>
                <div class="success-message" role="status"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php
                echo "<div class='rectangle'>";
                    echo "<div class='preview'>";
                    if (!empty($speclist['image_path'])) {
                        echo "<img src='" . htmlspecialchars($speclist['image_path']) . "' alt='Property image' style='width:100%; height:100%; object-fit:cover;'>";
                    }
                    echo "</div>";
                    echo "<div class='info'>";
                        echo "<h2 class='property'>" . htmlspecialchars($speclist['property_type']) . " Property, " . htmlspecialchars($speclist['city']) . ", St. " . htmlspecialchars($speclist['street_number']) . "</h2>";
                        echo "<p class='details'>Listing ID: " . htmlspecialchars($speclist['listing_id']) . "</p>";
                        echo "<p class='details'>Agent ID: " . htmlspecialchars($speclist['agent_id']) . "</p>";
                        echo "<p class='details'>Property ID: " . htmlspecialchars($speclist['property_id']) . "</p>";
                        echo "<p class='details'>Listing Type: " . htmlspecialchars($speclist['listing_type']) . "</p>";
                    echo "</div>";
                echo "</div>";
            ?>

            <?php if ($account_type === 'agent'): ?>
                <span class="bluepill"><a href="editlisting.php?property_id=<?php echo $speclist['property_id']; ?>">Edit Listing</a></span>
                <span class="redpill"><a href="deletelisting.php?property_id=<?php echo (int) $speclist['property_id']; ?>">Delete Listing</a></span>
            <?php endif; ?>
            <span class="redpill"><a href="<?= htmlspecialchars($return_page) ?>">Close</a></span>
            
