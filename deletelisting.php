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

    if (isset($_POST['delete_listing'])) {
        $id = (int)$_POST['property_id'];
        $conn->begin_transaction();

        $listing_stmt = $conn->prepare(
            "DELETE FROM listings WHERE property_id = ? AND agent_id = ?"
        );
        $listing_stmt->bind_param("ii", $id, $agent_id);

        $property_stmt = $conn->prepare(
            "DELETE FROM property_info WHERE property_id = ? AND agent_id = ?"
        );
        $property_stmt->bind_param("ii", $id, $agent_id);

        if ($listing_stmt->execute() && $property_stmt->execute()
            && $listing_stmt->affected_rows > 0
        ) {
            $conn->commit();
            $message = "<p style='color: #86efac; margin-bottom: 1rem;'>Deleted successfully!</p>";
        } else {
            $conn->rollback();
            $error = $listing_stmt->error ?: $property_stmt->error;
            $message = "<p style='color: #fda4af; margin-bottom: 1rem;'>Error or listing not found. " . htmlspecialchars($error) . "</p>";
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
            <h1 class="title">Delete Listing?</h1>

            <div class="card">
                <form method="POST" action="deletelisting.php">
                    <input type="hidden" name="property_id" value="<?= (int) $list_id ?>">
                    <?= $message ?>
                    <button class="btn-primary" type="submit" name="delete_listing">Confirm Delete</button>
                    <button class="btn-secondary" type="button" onclick="window.location.href='listing-indiv.php?property_id=<?= $list_id ?>';">Cancel</button>
                </form>
            </div>
        </main>
    
    </body>
</html>
