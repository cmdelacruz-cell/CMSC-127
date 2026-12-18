<?php

    session_start();
        
    include 'db.php';

    if (isset($_POST['signup'])) {
        $first_name = trim($_POST["first_name"]);
        $last_name = trim($_POST["last_name"]);
        $email = trim(strtolower($_POST["email"]));
        $contact_number = trim($_POST["contact_number"]);
        $account_type = trim($_POST["account_type"]);
        $client_type = trim($_POST["client_type"] ?? '');
        $agent = $_POST["agent"] ?? null;
        $password = $_POST["password"] ?? '';

        if (strlen($password) < 8) {
            $_SESSION['error'] = 'Password must be at least 8 characters long.';
            header('Location: loginpage.php');
            exit();
        }

        if ($account_type === 'client' && $client_type === '') {
            $_SESSION['error'] = 'Please select a client type.';
            header('Location: loginpage.php');
            exit();
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        if($account_type == "agent"){
            $duplicate_stmt = mysqli_prepare(
                $conn,
                'SELECT agent_id FROM agent WHERE LOWER(a_email) = LOWER(?) LIMIT 1'
            );
            mysqli_stmt_bind_param($duplicate_stmt, 's', $email);
            mysqli_stmt_execute($duplicate_stmt);
            mysqli_stmt_store_result($duplicate_stmt);

            if (mysqli_stmt_num_rows($duplicate_stmt) > 0) {
                mysqli_stmt_close($duplicate_stmt);
                $_SESSION['error'] = 'An account with that email already exists.';
                header('Location: loginpage.php');
                exit();
            }
            mysqli_stmt_close($duplicate_stmt);

            $sql = "INSERT INTO agent (a_first_name, a_last_name, a_email, a_contact_num, a_password)
            VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssss", $first_name, $last_name, $email, $contact_number, $hashed_password );
        }
        
        elseif($account_type == "client"){
            $duplicate_stmt = mysqli_prepare(
                $conn,
                'SELECT client_id FROM client WHERE LOWER(c_email) = LOWER(?) LIMIT 1'
            );
            mysqli_stmt_bind_param($duplicate_stmt, 's', $email);
            mysqli_stmt_execute($duplicate_stmt);
            mysqli_stmt_store_result($duplicate_stmt);

            if (mysqli_stmt_num_rows($duplicate_stmt) > 0) {
                mysqli_stmt_close($duplicate_stmt);
                $_SESSION['error'] = 'An account with that email already exists.';
                header('Location: loginpage.php');
                exit();
            }
            mysqli_stmt_close($duplicate_stmt);

            $agent = null;

            $agent_result = mysqli_query(
                $conn,
                'SELECT agent_id FROM agent ORDER BY agent_id ASC LIMIT 1'
            );

            if ($agent_result) {
                $fallback_agent = mysqli_fetch_assoc($agent_result);
                if ($fallback_agent) {
                    $agent = (int) $fallback_agent['agent_id'];
                }
                mysqli_free_result($agent_result);
            }

            if (!$agent) {
                echo "Error: No agent is available for client registration.";
                exit();
            }

            $sql = "INSERT INTO client (c_first_name, c_last_name, c_email, c_contact_num, client_type, agent_id, c_password)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssssis", $first_name, $last_name, $email, $contact_number, $client_type, $agent, $hashed_password);
        }

        // Execute query
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Account created successfully! You can now log in.";
            header("Location: loginpage.php");
            exit();
        } else {
            echo "Error: " . mysqli_error($conn);
        }

        mysqli_stmt_close($stmt);
    }



?>