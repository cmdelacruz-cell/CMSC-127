
<?php
session_start();
include 'db.php';

if (isset($_POST['login'])) {

    $email = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $login_account_type = strtolower(trim($_POST['login_account_type'] ?? ''));

    // Select table based on account type
    if ($login_account_type == "agent") {

        $sql = "SELECT * FROM agent WHERE LOWER(a_email) = LOWER(?) LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);

    } elseif ($login_account_type == "client") {

        $sql = "SELECT * FROM client WHERE LOWER(c_email) = LOWER(?) LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);

    } else {
        $_SESSION['error'] = "Invalid account type.";
        header("Location: loginpage.php");
        exit();
    }

    mysqli_stmt_bind_param($stmt, "s", $email);

    // Execute query
    mysqli_stmt_execute($stmt);

    // Get result
    $result = mysqli_stmt_get_result($stmt);

    $user = mysqli_fetch_assoc($result);

    if ($user) {

        // Get the correct password column
        if ($login_account_type == "agent") {
            $currentpass = $user['a_password'];
            $user_id = $user['agent_id'];
        } else {
            $currentpass = $user['c_password'];
            $user_id = $user['client_id'];
        }

        // Verify password
        $password_matches = password_verify($password, $currentpass);

        if (
            !$password_matches
            && $currentpass !== ''
            && hash_equals($currentpass, $password)
        ) {
            $password_matches = true;
        }

        if ($password_matches) {

            if (substr($currentpass, 0, 4) !== '$2y$'
                && substr($currentpass, 0, 4) !== '$2b$'
                && substr($currentpass, 0, 4) !== '$2a$'
            ) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);

                if ($login_account_type === 'agent') {
                    $upgrade_stmt = $conn->prepare(
                        'UPDATE agent SET a_password = ? WHERE agent_id = ?'
                    );
                    $upgrade_stmt->bind_param('si', $new_hash, $user_id);
                } else {
                    $upgrade_stmt = $conn->prepare(
                        'UPDATE client SET c_password = ? WHERE client_id = ?'
                    );
                    $upgrade_stmt->bind_param('si', $new_hash, $user_id);
                }

                $upgrade_stmt->execute();
                $upgrade_stmt->close();
            }

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $email;
            $_SESSION['account_type'] = $login_account_type;

            mysqli_stmt_close($stmt);

            if ($login_account_type == 'agent') {
                header("Location: agent_dashboard.php");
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

    header("Location: loginpage.php");
    exit();
}
?>
