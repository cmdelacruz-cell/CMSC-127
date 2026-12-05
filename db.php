<?php
$conn = mysqli_connect("localhost", "root", "", "realestate_db");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>