<?php
session_start();

if (isset($_SESSION['username'])) {
    header('Location: index.php');
    exit;
}

$server = 'localhost';
$db_name = 'volleyball_db'; 
$db_user = 'root';
$db_pass = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = 'Παρακαλώ συμπληρώστε username και password.';
    } else {
        $con = mysqli_connect($server, $db_user, $db_pass);

        if (!$con) {
            $error = 'Σφάλμα σύνδεσης: ' . mysqli_error($con);
        } else {
            mysqli_select_db($con, $db_name);
            mysqli_set_charset($con, "utf8");

            $escaped_user = mysqli_real_escape_string($con, $username);
            $query = "SELECT * FROM user WHERE username = '$escaped_user'";
            $result = mysqli_query($con, $query);
            
            if (!$result) {
                $error = 'Σφάλμα στη βάση δεδομένων: ' . mysqli_error($con);
            } else {
                if (mysqli_num_rows($result) == 0) {
                    $error = 'Λανθασμένο username ή password.';
                } else {
                    $row = mysqli_fetch_assoc($result);

                    if (!password_verify($password, $row['password'])) {
                        $error = 'Λανθασμένο username ή password.';
                    } elseif ($row['status'] == 'pending') {
                        $error = 'Ο λογαριασμός σας δεν έχει ενεργοποιηθεί ακόμα. Αναμένετε έγκριση από τον διαχειριστή.';
                    } else {
                        $_SESSION['username']   = $row['username'];
                        $_SESSION['role']       = $row['role'];
                        $_SESSION['first_name'] = $row['first_name'];
                        $_SESSION['last_name']  = $row['last_name'];
                        $_SESSION['user_id']    = $row['user_id']; 

                        mysqli_close($con);

                        header('Location: index.php');
                        exit;
                    }
                }
            }
            mysqli_close($con);
        }
    }
} 
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Είσοδος</title>
        <link rel="stylesheet" href="styles/style.css">
        <link rel="icon" type="image/png" href="media/aek.jpg">
        <style>
            .error-box {
                background: #3a0000;
                border: 1px solid #ff4444;
                border-radius: 6px;
                padding: 12px 16px;
                margin-bottom: 16px;
                color: #ff6666;
            }
        </style>
    </head>
    <body>
        <header><h1>Είσοδος</h1></header>

        <nav>
            <a href="index.php">Αρχική</a>
            <a href="clubs.php">Ομάδες</a>
            <a href="matches.php">Αγώνες</a>
            <a href="table.php">Βαθμολογία</a>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="admin.php">Admin Panel</a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'referee'): ?>
                <a href="add_result.php">Προσθήκη Αποτελέσματος</a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'club_admin'): ?>
                <a href="add_club.php">Προσθήκη Ομάδας</a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['username'])): ?>
                <a href="logout.php">Έξοδος</a>
            <?php else: ?>
                <a href="sign-up.php">Εγγραφή</a>
                <a href="login.php">Είσοδος</a>
            <?php endif; ?>
        </nav>

        <div class="container">
            <div class="card">
                <?php if ($error != ''): ?>
                    <div class="error-box">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form name="login_form" method="post" action="login.php">
                    <label>Username *</label>
                    <input type="text" name="username" required>
                    <br><br>

                    <label>Password *</label>
                    <input type="password" name="password" required>
                    <br><br>

                    <input type="submit" value="Submit" class="submit">
                </form>
            </div>
        </div>
        
    </body>
    
</html>