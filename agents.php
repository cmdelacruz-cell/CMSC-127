<?php
include 'db.php';

$sql = "SELECT * FROM agent";
$result = mysqli_query($conn, $sql);

while ($row = mysqli_fetch_assoc($result)) {
    echo '<option value="' . (int)$row['agent_id'] . '">'
        . htmlspecialchars($row['a_first_name']) . " "
        . htmlspecialchars($row['a_last_name']) . " - "
        . htmlspecialchars($row['area'])
        . '</option>';
}

?>