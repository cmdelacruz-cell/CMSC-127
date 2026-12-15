
<?php
session_start();
include 'db.php';

if (isset($_POST['login'])) {

    $email = $_POST['email'];
    $password = $_POST['password'];
    $login_account_type = $_POST['login_account_type'];

    // Select table based on account type
    if ($login_account_type == "agent") {

        $sql = "SELECT * FROM agent WHERE a_email = ?";
        $stmt = mysqli_prepare($conn, $sql);

    } elseif ($login_account_type == "client") {

        $sql = "SELECT * FROM client WHERE c_email = ?";
        $stmt = mysqli_prepare($conn, $sql);

    } else {
        $_SESSION['error'] = "Invalid account type.";
        header("Location: index.php");
        exit();
    }

    mysqli_stmt_bind_param($stmt, "s", $email);

    // Execute query
    mysqli_stmt_execute($stmt);

    // Get result
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {

        $user = mysqli_fetch_assoc($result);

        // Get the correct password column
        if ($login_account_type == "agent") {
            $currentpass = $user['a_password'];
            $user_id = $user['agent_id'];
        } else {
            $currentpass = $user['c_password'];
            $user_id = $user['client_id'];
        }

        // Verify password
        if (password_verify($password, $currentpass)) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $email;
            $_SESSION['account_type'] = $login_account_type;

            mysqli_stmt_close($stmt);

            if ($login_account_type == 'agent') {
                header("Location: index.php");
                exit();

            } elseif ($login_account_type == 'client') {
                header("Location: client_dashboard.php");
                exit();
            }

        } else {
            $_SESSION['error'] = "Incorrect email or password.";
        }

    } else {
        $_SESSION['error'] = "Incorrect email or password.";
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php");
    exit();
}
?>
