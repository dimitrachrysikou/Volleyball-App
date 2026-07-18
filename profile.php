<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$host = 'localhost';
$db = 'volleyball_db';
$db_user = 'root';
$db_pass = '';

$con = mysqli_connect($host, $db_user, $db_pass);
mysqli_select_db($con, $db);
mysqli_set_charset($con, "utf8");

$user_id = $_SESSION['user_id'];
$errors  = [];
$success = false;
$q = mysqli_query($con, "SELECT * FROM user WHERE user_id = '$user_id'");
$user = mysqli_fetch_assoc($q);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($first_name)) {
        $errors[] = 'Το όνομα είναι υποχρεωτικό.';
    } elseif (preg_match('/\d/', $first_name)) {
        $errors[] = 'Το όνομα δεν πρέπει να περιέχει ψηφία.';
    }

    if (empty($last_name)) {
        $errors[] = 'Το επίθετο είναι υποχρεωτικό.';
    } elseif (preg_match('/\d/', $last_name)) {
        $errors[] = 'Το επίθετο δεν πρέπει να περιέχει ψηφία.';
    }

    if (empty($phone)) {
        $errors[] = 'Το τηλέφωνο είναι υποχρεωτικό.';
    } elseif (!preg_match('/^\d{10}$/', $phone)) {
        $errors[] = 'Το τηλέφωνο πρέπει να αποτελείται από ακριβώς 10 ψηφία.';
    }

    if (empty($email)) {
        $errors[] = 'Το email είναι υποχρεωτικό.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Το email δεν έχει έγκυρη μορφή.';
    }

    if (!empty($new_password)) {
        if (strlen($new_password) < 5) {
            $errors[] = 'Ο νέος κωδικός πρέπει να έχει τουλάχιστον 5 χαρακτήρες.';
        } elseif (!preg_match('/[^a-zA-Z0-9]/', $new_password)) {
            $errors[] = 'Ο νέος κωδικός πρέπει να περιέχει τουλάχιστον ένα σύμβολο (!, #, $ κτλ).';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Οι νέοι κωδικοί δεν ταιριάζουν.';
        }
    }

    if (empty($errors)) {
        $fn_clean = mysqli_real_escape_string($con, $first_name);
        $ln_clean = mysqli_real_escape_string($con, $last_name);
        $phone_clean = mysqli_real_escape_string($con, $phone);
        $email_clean = mysqli_real_escape_string($con, $email);

        if (!empty($new_password)) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $hashed_clean = mysqli_real_escape_string($con, $hashed);
            mysqli_query($con, "UPDATE user SET
                first_name = '$fn_clean',
                last_name = '$ln_clean',
                phone = '$phone_clean',
                email = '$email_clean',
                password = '$hashed_clean'
                WHERE user_id = '$user_id'");
        } else {
            mysqli_query($con, "UPDATE user SET
                first_name = '$fn_clean',
                last_name = '$ln_clean',
                phone = '$phone_clean',
                email = '$email_clean'
                WHERE user_id = '$user_id'");
        }

        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        $q = mysqli_query($con, "SELECT * FROM user WHERE user_id = '$user_id'");
        $user = mysqli_fetch_assoc($q);
        $success = true;
    }
}

mysqli_close($con);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Προφίλ Χρήστη</title>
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
        .error-box ul {
            margin: 6px 0 0 0;
            padding-left: 18px;
        }
        .error-box li {
            margin-bottom: 4px;
            font-size: 14px;
        }
        .success-box {
            background: #003a00;
            border: 1px solid #44bb44;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 16px;
            color: #66dd66;
        }
        .hint {
            font-size: 12px;
            color: #888;
            margin: 2px 0 6px 0;
        }
        .readonly-field {
            background: #222;
            color: #888;
            border: 1px solid #333;
            border-radius: 4px;
            padding: 8px;
            width: 100%;
            box-sizing: border-box;
            margin: 5px 0 2px 0;
            font-size: 14px;
        }
        .section-label {
            font-weight: bold;
            color: #f7c600;
            font-size: 15px;
            margin: 20px 0 10px 0;
            border-bottom: 1px solid #333;
            padding-bottom: 4px;
        }
    </style>
</head>
<body>

<header><h1>Προφίλ Χρήστη</h1></header>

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

    <a href="profile.php" style="color:#f7c600;">Προφίλ</a>
    <a href="logout.php">Έξοδος</a>
</nav>

<div class="container">
    <div class="card">

        <?php if ($success): ?>
            <div class="success-box">Τα στοιχεία σας ενημερώθηκαν επιτυχώς!</div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Παρακαλώ διορθώστε τα παρακάτω:</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="profile.php">

            <div class="section-label">Στοιχεία Λογαριασμού (μη επεξεργάσιμα)</div>

            <label>Username</label>
            <div class="readonly-field"><?= htmlspecialchars($user['username']) ?></div>
            <div class="hint">Το username δεν μπορεί να αλλαχθεί.</div>
            <br>

            <label>Ρόλος</label>
            <div class="readonly-field">
                <?php
                $role_labels = [
                    'club_admin' => 'Διαχειριστής Συλλόγου',
                    'referee' => 'Διαιτητής',
                    'admin' => 'Διαχειριστής Συστήματος',
                ];
                echo htmlspecialchars($role_labels[$user['role']] ?? $user['role']);
                ?>
            </div>
            <div class="hint">Ο ρόλος δεν μπορεί να αλλαχθεί.</div>
            <br>

            <div class="section-label">Προσωπικά Στοιχεία</div>

            <label>Όνομα *</label>
            <input type="text" name="first_name"
                   value="<?= htmlspecialchars($_POST['first_name'] ?? $user['first_name']) ?>"
                   required>
            <div class="hint">Δεν επιτρέπονται ψηφία.</div>
            <br>

            <label>Επίθετο *</label>
            <input type="text" name="last_name"
                   value="<?= htmlspecialchars($_POST['last_name'] ?? $user['last_name']) ?>"
                   required>
            <div class="hint">Δεν επιτρέπονται ψηφία.</div>
            <br>

            <label>Τηλέφωνο *</label>
            <input type="tel" name="phone"
                   value="<?= htmlspecialchars($_POST['phone'] ?? $user['phone']) ?>">
            <div class="hint">Ακριβώς 10 ψηφία.</div>
            <br>

            <label>Email *</label>
            <input type="email" name="email"
                   value="<?= htmlspecialchars($_POST['email'] ?? $user['email']) ?>"
                   required>
            <br><br>

            <div class="section-label">Αλλαγή Κωδικού (προαιρετικό)</div>

            <label>Νέος Κωδικός</label>
            <input type="password" name="new_password">
            <div class="hint">Τουλάχιστον 5 χαρακτήρες και 1 σύμβολο. Αφήστε κενό για να μην αλλάξει.</div>
            <br>

            <label>Επιβεβαίωση Νέου Κωδικού</label>
            <input type="password" name="confirm_password">
            <br><br>

            <input type="submit" value="Αποθήκευση Αλλαγών" class="submit">

        </form>
    </div>
</div>

<footer>
    <p>&copy; 2025 Volleyball League</p>
</footer>

</body>
</html>