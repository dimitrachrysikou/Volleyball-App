<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'club_admin') {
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
$errors = [];
$success = '';
$edit_mode = false;
$team_data = null;
$players = [];
$existing_team_id = null;

// Έλεγχος αν ο club_admin έχει ήδη ομάδα
$q = mysqli_query($con, "SELECT team_id FROM user WHERE user_id = '$user_id'");
$user_row = mysqli_fetch_assoc($q);
$existing_team_id = $user_row['team_id'];

if ($existing_team_id) {
    $edit_mode = true;

    $q2 = mysqli_query($con, "SELECT tp.*, t.name AS team_name 
      FROM team_profile tp 
      JOIN team t ON t.team_id = tp.team_id 
      WHERE tp.team_id = '$existing_team_id'");
    $team_data = mysqli_fetch_assoc($q2);

    $q3 = mysqli_query($con, "SELECT * FROM player WHERE team_id = '$existing_team_id' ORDER BY jersey_number ASC");
    while ($row = mysqli_fetch_assoc($q3)) {
        $players[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $team_name = mysqli_real_escape_string($con, trim($_POST['team_name']       ?? ''));
    $coach = mysqli_real_escape_string($con, trim($_POST['coach']           ?? ''));
    $trainer = mysqli_real_escape_string($con, trim($_POST['trainer']         ?? ''));
    $physiotherapist = mysqli_real_escape_string($con, trim($_POST['physiotherapist'] ?? ''));
    $manager = mysqli_real_escape_string($con, trim($_POST['manager']         ?? ''));
    $statistician = mysqli_real_escape_string($con, trim($_POST['statistician']    ?? ''));
    $site_url = mysqli_real_escape_string($con, trim($_POST['site_url']        ?? ''));
    $video_url = mysqli_real_escape_string($con, trim($_POST['video_url']       ?? ''));

    if (empty($team_name)) {
        $errors[] = 'Το όνομα ομάδας είναι υποχρεωτικό.';
    }

    $logo_path = $team_data['logo'] ?? '';
    if (!empty($_FILES['logo']['name'])) {
        $logo_ext  = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $logo_name = 'logo_' . $user_id . '_' . time() . '.' . $logo_ext;
        $logo_dest = __DIR__ . '/uploads/' . $logo_name;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $logo_dest)) {
            $logo_path = mysqli_real_escape_string($con, 'uploads/' . $logo_name);
        } else {
            $errors[] = 'Αποτυχία αποθήκευσης logo. Βεβαιώσου ότι υπάρχει ο φάκελος uploads/.';
        }
    }

    $photo_path = $team_data['photo'] ?? '';
    if (!empty($_FILES['photo']['name'])) {
        $photo_ext  = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo_name = 'photo_' . $user_id . '_' . time() . '.' . $photo_ext;
        $photo_dest = __DIR__ . '/uploads/' . $photo_name;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $photo_dest)) {
            $photo_path = mysqli_real_escape_string($con, 'uploads/' . $photo_name);
        } else {
            $errors[] = 'Αποτυχία αποθήκευσης φωτογραφίας. Βεβαιώσου ότι υπάρχει ο φάκελος uploads/.';
        }
    }

    $video_path = $team_data['video_url'] ?? '';
    if (!empty($_FILES['video_file']['name'])) {
        $video_ext  = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
        $video_name = 'video_' . $user_id . '_' . time() . '.' . $video_ext;
        $video_dest = __DIR__ . '/uploads/' . $video_name;
        if (move_uploaded_file($_FILES['video_file']['tmp_name'], $video_dest)) {
            $video_path = mysqli_real_escape_string($con, 'uploads/' . $video_name);
        } else {
            $errors[] = 'Αποτυχία αποθήκευσης βίντεο.';
        }
    } elseif (!empty($video_url)) {
        $video_path = $video_url;
    }

    if (empty($errors)) {

        if (!$edit_mode) {
            mysqli_query($con, "INSERT INTO team (name) VALUES ('$team_name')");
            $new_team_id = mysqli_insert_id($con);
            $res = mysqli_query($con, "INSERT INTO team_profile
                (team_id, logo, photo, coach, trainer, physiotherapist, manager, statistician, site_url, video_url)
                VALUES (
                    '$new_team_id',
                    '$logo_path',
                    '$photo_path',
                    '$coach',
                    '$trainer',
                    '$physiotherapist',
                    '$manager',
                    '$statistician',
                    '$site_url',
                    '$video_path'
                )");

            if (!$res) {
                $errors[] = 'Σφάλμα team_profile INSERT: ' . mysqli_error($con);
            }

            for ($i = 1; $i <= 12; $i++) {
                $fn = mysqli_real_escape_string($con, trim($_POST["first_name_$i"] ?? ''));
                $ln = mysqli_real_escape_string($con, trim($_POST["last_name_$i"]  ?? ''));
                $pos = mysqli_real_escape_string($con, trim($_POST["position_$i"]   ?? ''));
                $jer = (int)($_POST["jersey_$i"] ?? 0);
                $hgt = mysqli_real_escape_string($con, trim($_POST["height_$i"]     ?? ''));
                $bdt = mysqli_real_escape_string($con, trim($_POST["birthdate_$i"]  ?? ''));

                mysqli_query($con, "INSERT INTO player
                    (team_id, first_name, last_name, position, jersey_number, height, birthdate)
                    VALUES ('$new_team_id', '$fn', '$ln', '$pos', '$jer', '$hgt', '$bdt')");
            }

            mysqli_query($con, "UPDATE user SET team_id = '$new_team_id' WHERE user_id = '$user_id'");

            $success = 'Η ομάδα προστέθηκε επιτυχώς!';
            $edit_mode = true;
            $existing_team_id = $new_team_id;

        } else {
            mysqli_query($con, "UPDATE team SET name = '$team_name' WHERE team_id = '$existing_team_id'");

            $res = mysqli_query($con, "UPDATE team_profile SET
                logo = '$logo_path',
                photo = '$photo_path',
                coach = '$coach',
                trainer = '$trainer',
                physiotherapist = '$physiotherapist',
                manager = '$manager',
                statistician = '$statistician',
                site_url = '$site_url',
                video_url = '$video_path'
                WHERE team_id = '$existing_team_id'");

            if (!$res) {
                $errors[] = 'Σφάλμα team_profile UPDATE: ' . mysqli_error($con);
            }

            $q_pl = mysqli_query($con, "SELECT player_id FROM player WHERE team_id = '$existing_team_id' ORDER BY jersey_number ASC");
            $existing_pids = [];
            while ($r = mysqli_fetch_assoc($q_pl)) {
                $existing_pids[] = $r['player_id'];
            }

            for ($i = 1; $i <= 12; $i++) {
                $fn = mysqli_real_escape_string($con, trim($_POST["first_name_$i"] ?? ''));
                $ln = mysqli_real_escape_string($con, trim($_POST["last_name_$i"]  ?? ''));
                $pos = mysqli_real_escape_string($con, trim($_POST["position_$i"]   ?? ''));
                $jer = (int)($_POST["jersey_$i"] ?? 0);
                $hgt = mysqli_real_escape_string($con, trim($_POST["height_$i"]     ?? ''));
                $bdt = mysqli_real_escape_string($con, trim($_POST["birthdate_$i"]  ?? ''));

                if (isset($existing_pids[$i - 1])) {
                    $pid = $existing_pids[$i - 1];
                    mysqli_query($con, "UPDATE player SET
                        first_name = '$fn',
                        last_name = '$ln',
                        position = '$pos',
                        jersey_number = '$jer',
                        height = '$hgt',
                        birthdate = '$bdt'
                        WHERE player_id = '$pid'");
                } else {
                    mysqli_query($con, "INSERT INTO player
                        (team_id, first_name, last_name, position, jersey_number, height, birthdate)
                        VALUES ('$existing_team_id', '$fn', '$ln', '$pos', '$jer', '$hgt', '$bdt')");
                }
            }

            $success = 'Τα στοιχεία ενημερώθηκαν επιτυχώς!';
        }

        $q2 = mysqli_query($con, "SELECT * FROM team_profile WHERE team_id = '$existing_team_id'");
        $team_data = mysqli_fetch_assoc($q2);
        $q3 = mysqli_query($con, "SELECT * FROM player WHERE team_id = '$existing_team_id' ORDER BY jersey_number ASC");
        $players = [];
        while ($row = mysqli_fetch_assoc($q3)) {
            $players[] = $row;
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
    <title><?= $edit_mode ? 'Επεξεργασία Ομάδας' : 'Προσθήκη Ομάδας' ?></title>
    <link rel="stylesheet" href="styles/style.css">
    <link rel="icon" type="image/png" href="media/aek.jpg">
    <style>
        .players-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .player-card {
            background: #2a2a2a;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 12px;
        }
        .player-card h4 {
            color: #f7c600;
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        .player-card label {
            font-size: 12px;
            color: #aaa;
            display: block;
            margin-top: 6px;
        }
        .player-card input,
        .player-card select {
            font-size: 13px;
            padding: 5px;
            margin: 2px 0;
        }
        .success-box {
            background: #003a00;
            border: 1px solid #44bb44;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 16px;
            color: #66dd66;
            text-align: center;
        }
        .error-box {
            background: #3a0000;
            border: 1px solid #ff4444;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 16px;
            color: #ff6666;
        }
        .error-box ul { margin: 6px 0 0 0; padding-left: 18px; }
        .section-label {
            color: #f7c600;
            font-weight: bold;
            font-size: 16px;
            margin: 20px 0 10px 0;
            border-bottom: 1px solid #333;
            padding-bottom: 6px;
        }
        .preview-img {
            max-width: 120px;
            max-height: 120px;
            border-radius: 6px;
            margin-top: 6px;
            display: block;
        }
        input[type="date"] {
            color-scheme: dark;
        }
    </style>
</head>
<body>

<header>
    <div class="header-container">
        <h1><?= $edit_mode ? 'Επεξεργασία Ομάδας' : 'Προσθήκη Ομάδας' ?></h1>
    </div>
</header>

<nav>
    <a href="index.php">Αρχική</a>
    <a href="clubs.php">Ομάδες</a>
    <a href="matches.php">Αγώνες</a>
    <a href="table.php">Βαθμολογία</a>

    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="admin.php">Admin Panel</a>
    <?php endif; ?>

    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'club_admin'): ?>
        <a href="add_club.php">Προσθήκη Ομάδας</a>
    <?php endif; ?>
    <a href="profile.php">Προφίλ</a>
    <a href="logout.php">Έξοδος</a>
</nav>

<div class="container">
    <div class="card">

        <?php if ($success): ?>
            <div class="success-box"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Παρακαλώ διορθώστε τα παρακάτω:</strong>
                <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" action="add_club.php" enctype="multipart/form-data">

            <div class="section-label">Στοιχεία Ομάδας</div>

            <label>Όνομα Ομάδας *</label>
            <input type="text" name="team_name"
                value="<?= htmlspecialchars($team_data['name'] ?? '') ?>" required>
            <br><br>

            <label>Site ομάδας *</label>
            <input type="url" name="site_url"
                   value="<?= htmlspecialchars($team_data['site_url'] ?? '') ?>"
                   placeholder="https://...">
            <br><br>

            <label>Logo ομάδας *</label>
            <?php if (!empty($team_data['logo'])): ?>
                <img src="<?= htmlspecialchars($team_data['logo']) ?>" class="preview-img" alt="Logo">
            <?php endif; ?>
            <input type="file" name="logo" accept="image/*" class="files">
            <br><br>

            <label>Φωτογραφία ομάδας *</label>
            <?php if (!empty($team_data['photo'])): ?>
                <img src="<?= htmlspecialchars($team_data['photo']) ?>" class="preview-img" alt="Φωτογραφία">
            <?php endif; ?>
            <input type="file" name="photo" accept="image/*" class="files">
            <br><br>

            <div class="section-label">Βίντεο</div>

            <label>Ανέβασμα αρχείου βίντεο</label>
            <input type="file" name="video_file" accept="video/*" class="files">
            <br><br>

            <?php if (!empty($team_data['video_url'])): ?>
                <label>Τρέχον βίντεο:</label><br>
                <?php if (str_starts_with($team_data['video_url'], 'http')): ?>
                    <a href="<?= htmlspecialchars($team_data['video_url']) ?>"
                       target="_blank" style="color:#f7c600;">
                        <?= htmlspecialchars($team_data['video_url']) ?>
                    </a>
                <?php else: ?>
                    <video width="300" controls style="margin-top:8px; border-radius:6px;">
                        <source src="<?= htmlspecialchars($team_data['video_url']) ?>">
                    </video>
                <?php endif; ?>
                <br><br>
            <?php endif; ?>

            <div class="section-label">Προσωπικό</div>

            <label>Προπονητής *</label>
            <input type="text" name="coach"
                   value="<?= htmlspecialchars($team_data['coach'] ?? '') ?>">
            <br><br>

            <label>Γυμναστής</label>
            <input type="text" name="trainer"
                   value="<?= htmlspecialchars($team_data['trainer'] ?? '') ?>">
            <br><br>

            <label>Φυσικοθεραπευτής</label>
            <input type="text" name="physiotherapist"
                   value="<?= htmlspecialchars($team_data['physiotherapist'] ?? '') ?>">
            <br><br>

            <label>Έφορος</label>
            <input type="text" name="manager"
                   value="<?= htmlspecialchars($team_data['manager'] ?? '') ?>">
            <br><br>

            <label>Στατιστικολόγος</label>
            <input type="text" name="statistician"
                   value="<?= htmlspecialchars($team_data['statistician'] ?? '') ?>">
            <br><br>

            <div class="section-label">Παίκτριες (12)</div>

            <div class="players-grid">
                <?php for ($i = 1; $i <= 12; $i++):
                    $p = $players[$i - 1] ?? [];
                    $bdt_val = '';
                    if (!empty($p['birthdate']) && $p['birthdate'] !== '0000-00-00') {
                        $bdt_val = $p['birthdate'];
                    }
                ?>
                <div class="player-card">
                    <h4>Παίκτρια <?= $i ?></h4>

                    <label>Όνομα *</label>
                    <input type="text" name="first_name_<?= $i ?>"
                           value="<?= htmlspecialchars($p['first_name'] ?? '') ?>">

                    <label>Επίθετο *</label>
                    <input type="text" name="last_name_<?= $i ?>"
                           value="<?= htmlspecialchars($p['last_name'] ?? '') ?>">

                    <label>Θέση *</label>
                    <select name="position_<?= $i ?>">
                        <option value="">-- Επιλογή --</option>
                        <?php
                        $positions = ['πασαδόρος', 'λίμπερο', 'ακραίος', 'κεντρικός', 'διαγώνιος'];
                        foreach ($positions as $pos):
                            $sel = (($p['position'] ?? '') === $pos) ? 'selected' : '';
                        ?>
                            <option value="<?= $pos ?>" <?= $sel ?>><?= $pos ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Αριθμός Φανέλας * (1-99)</label>
                    <input type="number" name="jersey_<?= $i ?>"
                           min="1" max="99"
                           value="<?= htmlspecialchars($p['jersey_number'] ?? '') ?>">

                    <label>Ύψος * (π.χ. 1.82)</label>
                    <input type="number" name="height_<?= $i ?>"
                           step="0.01" min="1.00" max="2.50"
                           value="<?= htmlspecialchars($p['height'] ?? '') ?>">

                    <label>Ημερομηνία Γέννησης *</label>
                    <input type="date" name="birthdate_<?= $i ?>"
                           min="1980-01-01" max="2010-12-31"
                           value="<?= htmlspecialchars($bdt_val) ?>">
                </div>
                <?php endfor; ?>
            </div>

            <br><br>
            <input type="submit"
                   value="<?= $edit_mode ? 'Αποθήκευση Αλλαγών' : 'Προσθήκη Ομάδας' ?>"
                   class="submit">

        </form>
    </div>
</div>

<footer>
    <p>&copy; 2025 Volleyball League</p>
</footer>

</body>
</html>