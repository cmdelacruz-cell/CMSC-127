<?php

    session_start();
        
    include 'db.php';

    if (isset($_POST['signup'])) {
        $first_name = $_POST["first_name"];
        $last_name = $_POST["last_name"];
        $email = $_POST["email"];
        $contact_number = $_POST["contact_number"];
        $account_type = $_POST["account_type"];
        $client_type = $_POST["client_type"];
        $agent = $_POST["agent"];
        $hashed_password = password_hash($_POST["password"], PASSWORD_DEFAULT);

        if($account_type == "agent"){
            $sql = "INSERT INTO agent (a_first_name, a_last_name, a_email, a_contact_num, a_password)
            VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssss", $first_name, $last_name, $email, $contact_number, $hashed_password );
        }
        
        elseif($account_type == "client"){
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