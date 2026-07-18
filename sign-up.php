<?php
session_start();

$host = 'localhost';
$db = 'volleyball_db'; 
$db_user = 'root';          
$db_pass = '';              
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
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

    if (empty($username)) {
        $errors[] = 'Το username είναι υποχρεωτικό.';
    } elseif (strpos($username, ' ') !== false) {
        $errors[] = 'Το username δεν πρέπει να περιέχει κενά.';
    }

    $valid_roles = ['club_admin', 'referee'];
    if (!in_array($role, $valid_roles)) {
        $errors[] = 'Παρακαλώ επιλέξτε έγκυρο ρόλο.';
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

    if (empty($password)) {
        $errors[] = 'Ο κωδικός είναι υποχρεωτικός.';
    } elseif (strlen($password) < 5) {
        $errors[] = 'Ο κωδικός πρέπει να έχει τουλάχιστον 5 χαρακτήρες.';
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = 'Ο κωδικός πρέπει να περιέχει τουλάχιστον ένα σύμβολο (!, #, $ κ.λπ.).';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Οι κωδικοί δεν ταιριάζουν.';
    }

    if (empty($errors)) {

        $con = mysqli_connect($host, $db_user, $db_pass);
        
        if (!$con) {
            $errors[] = 'Πρόβλημα στη σύνδεση με τη βάση δεδομένων: ' . mysqli_error($con);
        } else {
            mysqli_select_db($con, $db);
            mysqli_set_charset($con, "utf8");

            $username_clean = mysqli_real_escape_string($con, $username);
            $query_check = "SELECT * FROM user WHERE username = '$username_clean'";
            $result_check = mysqli_query($con, $query_check);
            
            if (mysqli_num_rows($result_check) > 0) {
                $errors[] = 'Το username χρησιμοποιείται ήδη. Παρακαλώ επιλέξτε άλλο.';
            } else {
                $first_name_clean = mysqli_real_escape_string($con, $first_name);
                $last_name_clean = mysqli_real_escape_string($con, $last_name);
                $role_clean = mysqli_real_escape_string($con, $role);
                $phone_clean = mysqli_real_escape_string($con, $phone);
                $email_clean = mysqli_real_escape_string($con, $email);

                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $hashed_clean = mysqli_real_escape_string($con, $hashed);

                $query_insert = "INSERT INTO user (first_name, last_name, username, role, phone, email, password, status) 
                                 VALUES ('$first_name_clean', '$last_name_clean', '$username_clean', '$role_clean', '$phone_clean', '$email_clean', '$hashed_clean', 'pending')";
                
                if (mysqli_query($con, $query_insert)) {
                    $success = true;
                } else {
                    $errors[] = 'Σφάλμα κατά την εγγραφή: ' . mysqli_error($con);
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
        <title>Εγγραφή</title>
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
                padding: 20px;
                color: #66dd66;
                text-align: center;
            }
            .success-box a {
                color: #f7c600;
                font-weight: bold;
            }
            .hint {
                font-size: 12px;
                color: #888;
                margin: 2px 0 4px 0;
            }
            #username-feedback {
                font-size: 12px;
                min-height: 16px;
                margin: 2px 0 4px 0;
            }
            .ok   { color: #66dd66; }
            .fail { color: #ff6666; }
        </style>
    </head>

    <body>
        <header><h1>Εγγραφή</h1></header>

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
                <a href="profile.php">Προφίλ</a>
                <a href="logout.php">Έξοδος</a>
            <?php else: ?>
                <a href="sign-up.php">Εγγραφή</a>
                <a href="login.php">Είσοδος</a>
            <?php endif; ?>
        </nav>

        <div class="container">
            <div class="card">

                <?php if ($success): ?>

                    <div class="success-box">
                        <strong>Η εγγραφή σας ολοκληρώθηκε!</strong><br><br>
                        Ο λογαριασμός σας είναι σε αναμονή έγκρισης από τον διαχειριστή.<br>
                        Θα μπορείτε να συνδεθείτε μόλις ενεργοποιηθεί.<br><br>
                        <a href="login.php">Μετάβαση στην Είσοδο</a>
                    </div>

                <?php else: ?>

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

                    <form name="signup_form" method="post" action="sign-up.php" novalidate>

                        <label>Όνομα *</label>
                        <input type="text" name="first_name"
                               value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                               required>
                        <div class="hint">Δεν επιτρέπονται ψηφία.</div>
                        <br>

                        <label>Επίθετο *</label>
                        <input type="text" name="last_name"
                               value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                               required>
                        <div class="hint">Δεν επιτρέπονται ψηφία.</div>
                        <br>

                        <label>Username *</label>
                        <input type="text" name="username" id="username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               autocomplete="off" required>
                        <div id="username-feedback" class="hint">Χωρίς κενά.</div>
                        <br>

                        <label>Ρόλος *</label>
                        <select name="role" required>
                            <option value="">-- Επιλέξτε --</option>
                            <option value="club_admin"
                                 <?= (($_POST['role'] ?? '') === 'club_admin') ? 'selected' : '' ?>>
                                Διαχειριστής Συλλόγου
                            </option>
                            <option value="referee"
                                 <?= (($_POST['role'] ?? '') === 'referee') ? 'selected' : '' ?>>
                                Διαιτητής
                            </option>
                        </select>
                        <br>
                        <br>

                        <label>Τηλέφωνο *</label>
                        <input type="tel" name="phone"
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        <div class="hint">Ακριβώς 10 ψηφία.</div>
                        <br>

                        <label>Email *</label>
                        <input type="email" name="email"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required>
                        <br>
                        <br>

                        <label>Password *</label>
                        <input type="password" name="password" required>
                        <div class="hint">Τουλάχιστον 5 χαρακτήρες και 1 σύμβολο (!, #, $ κ.λπ.).</div>
                        <br>

                        <label>Επιβεβαίωση Password *</label>
                        <input type="password" name="confirm_password" required>
                        <br>
                        <br>

                        <input type="submit" value="Submit" class="submit">

                    </form>

                <?php endif; ?>

            </div>
            
        </div>

        <script>
        const usernameInput = document.getElementById('username');
        const feedback = document.getElementById('username-feedback');
        let timer;

        usernameInput.addEventListener('input', function () {
            clearTimeout(timer);
            const val = this.value.trim();

            if (val === '') {
                feedback.textContent = 'Χωρίς κενά.';
                feedback.className = 'hint';
                return;
            }
            if (val.includes(' ')) {
                feedback.textContent = 'Δεν επιτρέπονται κενά.';
                feedback.className = 'fail';
                return;
            }

            feedback.textContent = 'Έλεγχος διαθεσιμότητας...';
            feedback.className = 'hint';

            timer = setTimeout(() => {
                fetch('check_username.php?username=' + encodeURIComponent(val))
                    .then(r => r.json())
                    .then(data => {
                        if (data.available) {
                            feedback.textContent = 'Διαθέσιμο!';
                            feedback.className = 'ok';
                        } else {
                            feedback.textContent = 'Χρησιμοποιείται ήδη.';
                            feedback.className = 'fail';
                        }
                    });
            }, 500);
        });
        </script>

    </body>
    
</html>