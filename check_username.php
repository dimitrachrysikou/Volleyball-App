<?php

header('Content-Type: application/json');

$server = 'localhost';
$db_name = 'volleyball_db'; 
$db_user = 'root';
$db_pass = '';

$username = isset($_GET['username']) ? trim($_GET['username']) : '';

if ($username == '' || strpos($username, ' ') !== false) {
    echo json_encode(['available' => false]);
    exit;
}
$con = mysqli_connect($server, $db_user, $db_pass);

if (!$con) {
    echo json_encode(['available' => false]);
    exit;
}

mysqli_select_db($con, $db_name);
mysqli_set_charset($con, "utf8");

$escaped = mysqli_real_escape_string($con, $username);
$result = mysqli_query($con, "SELECT * FROM user WHERE username = '$escaped'");

if (mysqli_num_rows($result) == 0) {
    echo json_encode(['available' => true]);
} else {
    echo json_encode(['available' => false]);
}

mysqli_close($con);
?>