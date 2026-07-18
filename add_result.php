<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'referee') {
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

$errors = [];
$success = false;
$match_id = isset($_GET['match_id']) ? (int)$_GET['match_id'] : 0;

$match = null;
if ($match_id > 0) {
    $q_match = mysqli_query($con, "
        SELECT m.*, 
               th.name AS home_name, 
               ta.name AS away_name,
               md.number AS matchday_number
        FROM `match` m
        JOIN team th ON th.team_id = m.home_team_id
        JOIN team ta ON ta.team_id = m.away_team_id
        JOIN matchday md ON md.matchday_id = m.matchday_id
        WHERE m.match_id = '$match_id' AND m.status = 'not_played'
    ");
    $match = mysqli_fetch_assoc($q_match);
    if (!$match) {
        header('Location: matches.php');
        exit;
    }
}

// Αγώνες χωρίς αποτέλεσμα 
$q_unplayed = mysqli_query($con, "
    SELECT m.match_id, m.date,
           th.name AS home_name,
           ta.name AS away_name,
           md.number AS matchday_number
    FROM `match` m
    JOIN team th ON th.team_id = m.home_team_id
    JOIN team ta ON ta.team_id = m.away_team_id
    JOIN matchday md ON md.matchday_id = m.matchday_id
    WHERE m.status = 'not_played'
    ORDER BY md.number ASC, m.date ASC
");
$unplayed_matches = [];
while ($row = mysqli_fetch_assoc($q_unplayed)) {
    $unplayed_matches[] = $row;
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $post_match_id = (int)($_POST['match_id'] ?? 0);

    if ($post_match_id <= 0) {
        $errors[] = 'Παρακαλώ επιλέξτε αγώνα.';
    }

    $sets_home = [];
    $sets_away = [];
    for ($i = 1; $i <= 5; $i++) {
        $sh = trim($_POST["set{$i}_home"] ?? '');
        $sa = trim($_POST["set{$i}_away"] ?? '');
        $sets_home[] = ($sh !== '') ? (int)$sh : null;
        $sets_away[] = ($sa !== '') ? (int)$sa : null;
    }

    $played_sets = 0;
    for ($i = 0; $i < 5; $i++) {
        if ($sets_home[$i] !== null && $sets_away[$i] !== null) {
            $played_sets++;
        }
    }
    if ($played_sets < 3) {
        $errors[] = 'Πρέπει να συμπληρωθούν τουλάχιστον 3 σετ.';
    }

    if (empty($errors)) {
        $home_wins = 0;
        $away_wins = 0;
        for ($i = 0; $i < $played_sets; $i++) {
            if ($sets_home[$i] > $sets_away[$i]) $home_wins++;
            else $away_wins++;
        }
        if ($home_wins < 3 && $away_wins < 3) {
            $errors[] = 'Ο αγώνας πρέπει να έχει μία ομάδα με 3 νίκες σετ.';
        }
        if ($home_wins + $away_wins != $played_sets) {
            $errors[] = 'Μη έγκυρος αριθμός σετ.';
        }
    }

    $sheet_path = '';
    if (!empty($_FILES['match_sheet']['name'])) {
        $sheet_ext = pathinfo($_FILES['match_sheet']['name'], PATHINFO_EXTENSION);
        $sheet_name = 'sheet_' . $post_match_id . '_' . time() . '.' . $sheet_ext;
        $sheet_dest = __DIR__ . '/uploads/' . $sheet_name;
        if (move_uploaded_file($_FILES['match_sheet']['tmp_name'], $sheet_dest)) {
            $sheet_path = mysqli_real_escape_string($con, 'uploads/' . $sheet_name);
        } else {
            $errors[] = 'Αποτυχία αποθήκευσης φύλλου αγώνα. Βεβαιώσου ότι υπάρχει ο φάκελος uploads/.';
        }
    }

    if (empty($errors)) {
        $home_score_arr = [];
        $away_score_arr = [];
        for ($i = 0; $i < $played_sets; $i++) {
            $home_score_arr[] = $sets_home[$i];
            $away_score_arr[] = $sets_away[$i];
        }
        $home_score = mysqli_real_escape_string($con, implode(',', $home_score_arr));
        $away_score = mysqli_real_escape_string($con, implode(',', $away_score_arr));

        $home_sets_won = 0;
        $away_sets_won = 0;
        for ($i = 0; $i < $played_sets; $i++) {
            if ($home_score_arr[$i] > $away_score_arr[$i]) $home_sets_won++;
            else $away_sets_won++;
        }

        $pm_id = mysqli_real_escape_string($con, $post_match_id);
        $ref_id = mysqli_real_escape_string($con, $_SESSION['user_id']);

        $col_check = mysqli_query($con, "SHOW COLUMNS FROM `match` LIKE 'match_sheet'");
        if (mysqli_num_rows($col_check) == 0) {
            mysqli_query($con, "ALTER TABLE `match` ADD COLUMN `match_sheet` varchar(255) DEFAULT NULL");
        }
        $col_check2 = mysqli_query($con, "SHOW COLUMNS FROM `match` LIKE 'referee_id'");
        if (mysqli_num_rows($col_check2) == 0) {
            mysqli_query($con, "ALTER TABLE `match` ADD COLUMN `referee_id` int(11) DEFAULT NULL");
        }

        $res = mysqli_query($con, "UPDATE `match` SET
            home_score = '$home_score',
            away_score = '$away_score',
            match_sheet = '$sheet_path',
            referee_id = '$ref_id',
            status = 'pending'
            WHERE match_id = '$pm_id' AND status = 'not_played'
        ");

        if ($res && mysqli_affected_rows($con) > 0) {
            $success = true;
            $match_id = 0;
            $match = null;
            $q_unplayed2 = mysqli_query($con, "
                SELECT m.match_id, m.date,
                       th.name AS home_name,
                       ta.name AS away_name,
                       md.number AS matchday_number
                FROM `match` m
                JOIN team th ON th.team_id = m.home_team_id
                JOIN team ta ON ta.team_id = m.away_team_id
                JOIN matchday md ON md.matchday_id = m.matchday_id
                WHERE m.status = 'not_played'
                ORDER BY md.number ASC, m.date ASC
            ");
            $unplayed_matches = [];
            while ($row = mysqli_fetch_assoc($q_unplayed2)) {
                $unplayed_matches[] = $row;
            }
        } else {
            $errors[] = 'Σφάλμα κατά την αποθήκευση: ' . mysqli_error($con);
        }
    }
}

mysqli_close($con);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Προσθήκη Αποτελέσματος</title>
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
        .error-box ul { margin: 6px 0 0 0; padding-left: 18px; }
        .error-box li { margin-bottom: 4px; font-size: 14px; }
        .success-box {
            background: #003a00;
            border: 1px solid #44bb44;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 16px;
            color: #66dd66;
            text-align: center;
        }
        .success-box a { color: #f7c600; font-weight: bold; }
        .match-title {
            background: #2b2b2b;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            color: #f7c600;
            border: 1px solid #444;
        }
        .match-title span { color: white; font-size: 14px; display: block; margin-top: 4px; }
        .sets-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .sets-table th {
            background: #f7c600;
            color: black;
            padding: 10px;
            text-align: center;
            font-size: 14px;
        }
        .sets-table td {
            padding: 10px;
            text-align: center;
            border: 1px solid #333;
        }
        .sets-table input[type="number"] {
            width: 80px;
            text-align: center;
            padding: 6px;
            font-size: 16px;
            background: #111;
            color: white;
            border: 1px solid #555;
            border-radius: 4px;
        }
        .set-row-label {
            font-weight: bold;
            color: #f7c600;
            font-size: 13px;
        }
        .section-label {
            font-weight: bold;
            color: #f7c600;
            font-size: 15px;
            margin: 20px 0 10px 0;
            border-bottom: 1px solid #333;
            padding-bottom: 4px;
        }
        .hint { font-size: 12px; color: #888; margin: 2px 0 6px 0; }
        .no-matches-msg {
            text-align: center;
            color: #aaa;
            padding: 20px;
            font-size: 16px;
        }
    </style>
</head>
<body>

<header><h1>Καταχώρηση Αποτελέσματος Αγώνα</h1></header>

<nav>
    <a href="index.php">Αρχική</a>
    <a href="clubs.php">Ομάδες</a>
    <a href="matches.php">Αγώνες</a>
    <a href="table.php">Βαθμολογία</a>

    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="admin.php">Admin Panel</a>
    <?php endif; ?>

    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'referee'): ?>
        <a href="add_result.php" style="color:#f7c600;">Προσθήκη Αποτελέσματος</a>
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
                Το αποτέλεσμα καταχωρήθηκε επιτυχώς και αναμένει έγκριση από τον διαχειριστή!<br><br>
                <a href="matches.php">Επιστροφή στους Αγώνες</a>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Παρακαλώ διορθώστε τα παρακάτω:</strong>
                <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <?php if (empty($unplayed_matches) && !$success): ?>
            <div class="no-matches-msg">
                Δεν υπάρχουν αγώνες που αναμένουν αποτέλεσμα.
            </div>
        <?php elseif (!$success): ?>

            <form method="post" action="add_result.php" enctype="multipart/form-data">

                <div class="section-label">Επιλογή Αγώνα</div>

                <?php if ($match): ?>
                    <input type="hidden" name="match_id" value="<?= $match['match_id'] ?>">
                    <div class="match-title">
                        <?= htmlspecialchars($match['matchday_number']) ?>η Αγωνιστική
                        <span>
                            <?= htmlspecialchars($match['home_name']) ?>
                            vs
                            <?= htmlspecialchars($match['away_name']) ?>
                            <?php if ($match['date']): ?>
                                &nbsp;|&nbsp; <?= date('d/m/Y', strtotime($match['date'])) ?>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php else: ?>
                    <label>Επιλέξτε Αγώνα *</label>
                    <select name="match_id" required>
                        <option value="">-- Επιλέξτε αγώνα --</option>
                        <?php foreach ($unplayed_matches as $um): ?>
                            <option value="<?= $um['match_id'] ?>"
                                <?= (isset($_POST['match_id']) && $_POST['match_id'] == $um['match_id']) ? 'selected' : '' ?>>
                                <?= $um['matchday_number'] ?>η Αγωνιστική:
                                <?= htmlspecialchars($um['home_name']) ?> vs <?= htmlspecialchars($um['away_name']) ?>
                                <?php if ($um['date']): ?>
                                    (<?= date('d/m/Y', strtotime($um['date'])) ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <br><br>
                <?php endif; ?>

                <div class = "section-label">Σκορ Σετ</div>
                <p class = "hint">Συμπληρώστε μόνο τα σετ που παίχτηκαν (3 έως 5). Αφήστε κενά τα σετ που δεν παίχτηκαν.</p>

                <div class="table-container">
                    <table class="sets-table">
                        <tr>
                            <th>Σετ</th>
                            <th>Γηπεδούχος (Home)</th>
                            <th>Φιλοξενούμενος (Away)</th>
                        </tr>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <tr>
                            <td class="set-row-label">
                                <?= $i == 5 ? 'Σετ 5 (Tie-break)' : "Σετ $i" ?>
                            </td>
                            <td>
                                <input type="number"
                                       name="set<?= $i ?>_home"
                                       min="0" max="25"
                                       placeholder="-"
                                       value="<?= htmlspecialchars($_POST["set{$i}_home"] ?? '') ?>">
                            </td>
                            <td>
                                <input type="number"
                                       name="set<?= $i ?>_away"
                                       min="0" max="25"
                                       placeholder="-"
                                       value="<?= htmlspecialchars($_POST["set{$i}_away"] ?? '') ?>">
                            </td>
                        </tr>
                        <?php endfor; ?>
                    </table>
                </div>

                <br>
                <div class="section-label">Φύλλο Αγώνα</div>

                <label>Ανέβασμα Φύλλου Αγώνα (PDF/εικόνα)</label>
                <input type="file" name="match_sheet" class="files" accept=".pdf,.jpg,.jpeg,.png">
                <div class="hint">Αποδεκτά αρχεία: PDF, JPG, PNG</div>
                <br><br>

                <input type="submit" value="Υποβολή Αποτελέσματος" class="submit">

            </form>

        <?php endif; ?>

    </div>
</div>

<footer>
    <p>&copy; 2025 Volleyball League</p>
</footer>

</body>
</html>