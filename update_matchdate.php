<?php
session_start();

if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'referee' && $_SESSION['role'] !== 'admin')) {
        echo json_encode(['success' => false, 'message' => 'Μόνο ο διαιτητής μπορεί να αλλάξει ημερομηνίες']);
    exit;
}

$host = 'localhost';
$db = 'volleyball_db';
$db_user = 'root';
$db_pass = '';

$con = mysqli_connect($host, $db_user, $db_pass);
mysqli_select_db($con, $db);
mysqli_set_charset($con, "utf8");

$match_id = isset($_POST['match_id']) ? (int)$_POST['match_id'] : 0;
$date = isset($_POST['date']) ? $_POST['date'] : '';

if (!$match_id || !$date) {
    echo json_encode(['success' => false, 'message' => 'Λείπουν δεδομένα']);
    exit;
}

$query = "UPDATE `match` SET date = '$date' WHERE match_id = $match_id";
$result = mysqli_query($con, $query);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Ημερομηνία ενημερώθηκε']);
} else {
    echo json_encode(['success' => false, 'message' => 'Σφάλμα ενημέρωσης: ' . mysqli_error($con)]);
}

mysqli_close($con);
?>