<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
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

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'activate_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            mysqli_query($con, "UPDATE user SET status='active' WHERE user_id='$uid' AND status='pending'");
            $success_msg = 'Ο χρήστης ενεργοποιήθηκε επιτυχώς.';
        }
    }

    if ($action === 'deactivate_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            mysqli_query($con, "UPDATE user SET status='pending' WHERE user_id='$uid' AND role != 'admin'");
            $success_msg = 'Ο χρήστης απενεργοποιήθηκε.';
        }
    }
 
    if ($action === 'validate_match') {
        $mid = (int)($_POST['match_id'] ?? 0);
        if ($mid > 0) {
            $q_m = mysqli_query($con, "SELECT * FROM `match` WHERE match_id='$mid' AND status='pending'");
            $match_data = mysqli_fetch_assoc($q_m);

            if ($match_data) {
                mysqli_query($con, "UPDATE `match` SET status='valid' WHERE match_id='$mid'");
                update_standings($con, $match_data);
                $success_msg = 'Ο αγώνας επικυρώθηκε και η βαθμολογία ενημερώθηκε.';
            }
        }
    }

    if ($action === 'reject_match') {
        $mid = (int)($_POST['match_id'] ?? 0);
        if ($mid > 0) {
            mysqli_query($con, "UPDATE `match` SET status='not_played', home_score=NULL, away_score=NULL, match_sheet=NULL, referee_id=NULL WHERE match_id='$mid' AND status='pending'");
            $success_msg = 'Το αποτέλεσμα απορρίφθηκε. Ο αγώνας επιστράφηκε σε κατάσταση «not_played».';
        }
    }

    if ($action === 'generate_schedule') {
        generate_schedule($con);
        $success_msg = 'Η κλήρωση ολοκληρώθηκε επιτυχώς!';
    }
}

$filter_role = $_GET['filter_role']   ?? 'all';
$filter_status = $_GET['filter_status'] ?? 'all';

$where_parts = ["role != 'admin'"];
if ($filter_role !== 'all') $where_parts[] = "role = '" . mysqli_real_escape_string($con, $filter_role) . "'";
if ($filter_status !== 'all') $where_parts[] = "status = '" . mysqli_real_escape_string($con, $filter_status) . "'";

$where_sql = implode(' AND ', $where_parts);
$q_users = mysqli_query($con, "SELECT * FROM user WHERE $where_sql ORDER BY status ASC, role ASC, last_name ASC");

$filter_match = $_GET['filter_match'] ?? 'all';

$match_where = '';
if ($filter_match === 'valid') $match_where = "WHERE m.status = 'valid'";
elseif ($filter_match === 'pending') $match_where = "WHERE m.status = 'pending'";
elseif ($filter_match === 'not_played') $match_where = "WHERE m.status = 'not_played'";

$q_matches = mysqli_query($con, "
    SELECT m.*,
           th.name AS home_name,
           ta.name AS away_name,
           md.number AS matchday_number,
           u.username AS referee_username,
           u.first_name AS referee_fn,
           u.last_name  AS referee_ln
    FROM `match` m
    JOIN team th ON th.team_id = m.home_team_id
    JOIN team ta ON ta.team_id = m.away_team_id
    JOIN matchday md ON md.matchday_id = m.matchday_id
    LEFT JOIN user u ON u.user_id = m.referee_id
    $match_where
    ORDER BY md.number ASC, m.date ASC
");

function update_standings($con, $match_data) {
    $home_id = (int)$match_data['home_team_id'];
    $away_id = (int)$match_data['away_team_id'];
    $md_id = (int)$match_data['matchday_id'];

    $home_pts_arr = explode(',', $match_data['home_score']);
    $away_pts_arr = explode(',', $match_data['away_score']);

    $home_sets = 0; $away_sets = 0;
    foreach ($home_pts_arr as $idx => $hp) {
        $ap = (int)($away_pts_arr[$idx] ?? 0);
        if ((int)$hp > $ap) $home_sets++; else $away_sets++;
    }
    $total_sets = $home_sets + $away_sets;

    if ($home_sets == 3 && $away_sets <= 1) {
        $home_pts = 3; $away_pts = 0;
    } elseif ($home_sets == 3 && $away_sets == 2) {
        $home_pts = 2; $away_pts = 1;
    } elseif ($away_sets == 3 && $home_sets <= 1) {
        $home_pts = 0; $away_pts = 3;
    } else {
        $home_pts = 1; $away_pts = 2;
    }
    $home_win = ($home_sets > $away_sets) ? 1 : 0;
    $away_win = ($away_sets > $home_sets) ? 1 : 0;

    foreach ([
        ['team' => $home_id, 'pts' => $home_pts, 'wins' => $home_win, 'losses' => $away_win, 'sf' => $home_sets, 'sa' => $away_sets],
        ['team' => $away_id, 'pts' => $away_pts, 'wins' => $away_win, 'losses' => $home_win, 'sf' => $away_sets, 'sa' => $home_sets],
    ] as $entry) {
        $tid = $entry['team'];
        $q_st = mysqli_query($con, "SELECT * FROM standing WHERE matchday_id='$md_id' AND team_id='$tid'");
        if (mysqli_num_rows($q_st) > 0) {
            mysqli_query($con, "UPDATE standing SET
                points = points + {$entry['pts']},
                wins = wins + {$entry['wins']},
                losses = losses + {$entry['losses']},
                sets_for = sets_for + {$entry['sf']},
                sets_against = sets_against + {$entry['sa']}
                WHERE matchday_id='$md_id' AND team_id='$tid'");
        } else {
            mysqli_query($con, "INSERT INTO standing (matchday_id, team_id, points, wins, losses, sets_for, sets_against)
                VALUES ('$md_id', '$tid', '{$entry['pts']}', '{$entry['wins']}', '{$entry['losses']}', '{$entry['sf']}', '{$entry['sa']}')");
        }
    }
}

function generate_schedule($con) {
    mysqli_query($con, "DELETE FROM `match` WHERE status = 'not_played'");
    mysqli_query($con, "DELETE FROM matchday WHERE matchday_id NOT IN (SELECT DISTINCT matchday_id FROM `match`)");

    $q_teams = mysqli_query($con, "SELECT team_id FROM team ORDER BY team_id ASC");
    $teams = [];
    while ($t = mysqli_fetch_assoc($q_teams)) $teams[] = (int)$t['team_id'];

    $n = count($teams);
    if ($n < 2 || $n % 2 !== 0) return false;

    $rounds = $n - 1;
    $half = $n / 2;

    $q_last = mysqli_query($con, "SELECT MAX(matchday_id) AS last_id FROM matchday");
    $last = mysqli_fetch_assoc($q_last);
    $md_offset = (int)($last['last_id'] ?? 0);

    $rotation = $teams;
    $fixed = array_shift($rotation); 
    $matchday_ids = [];

    for ($r = 0; $r < $rounds; $r++) {
        mysqli_query($con, "INSERT INTO matchday (number, date) VALUES (" . ($md_offset + $r + 1) . ", NULL)");
        $matchday_ids[$r] = mysqli_insert_id($con);

        $circle = array_merge([$fixed], $rotation);
        for ($i = 0; $i < $half; $i++) {
            $home = $circle[$i];
            $away = $circle[$n - 1 - $i];
            mysqli_query($con, "INSERT INTO `match` (matchday_id, home_team_id, away_team_id, status)
                VALUES ({$matchday_ids[$r]}, $home, $away, 'not_played')");
        }
        array_push($rotation, array_shift($rotation));
    }

    $rotation = $teams;
    array_shift($rotation);

    for ($r = 0; $r < $rounds; $r++) {
        mysqli_query($con, "INSERT INTO matchday (number, date) VALUES (" . ($md_offset + $rounds + $r + 1) . ", NULL)");
        $md_id2 = mysqli_insert_id($con);

        $circle = array_merge([$fixed], $rotation);
        for ($i = 0; $i < $half; $i++) {
            $home = $circle[$n - 1 - $i]; 
            $away = $circle[$i];
            mysqli_query($con, "INSERT INTO `match` (matchday_id, home_team_id, away_team_id, status)
                VALUES ($md_id2, $home, $away, 'not_played')");
        }
        array_push($rotation, array_shift($rotation));
    }
    return true;
}

mysqli_close($con);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error_msg)) {
    $qs = http_build_query(['filter_role' => $filter_role, 'filter_status' => $filter_status, 'filter_match' => $filter_match, 'msg' => urlencode($success_msg)]);
    header("Location: admin.php?$qs");
    exit;
}

if (isset($_GET['msg']) && $_GET['msg'] !== '') {
    $success_msg = htmlspecialchars(urldecode($_GET['msg']));
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="styles/style.css">
    <link rel="icon" type="image/png" href="media/aek.jpg">
    <style>
        .admin-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .tab-btn {
            background: #2b2b2b;
            color: #f7c600;
            border: 1px solid #444;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            text-decoration: none;
            transition: 0.2s;
        }
        .tab-btn:hover, .tab-btn.active {
            background: #f7c600;
            color: black;
        }
        .section-block { display: none; }
        .section-block.visible { display: block; }

        .filter-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 16px;
            align-items: center;
        }
        .filter-bar label { color: #f7c600; font-size: 13px; font-weight: bold; }
        .filter-bar select {
            width: auto;
            padding: 6px 10px;
            font-size: 13px;
        }
        .filter-bar button {
            background: #f7c600;
            color: black;
            border: none;
            padding: 7px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        .admin-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .admin-table th {
            background: #f7c600; color: black;
            padding: 9px 10px; text-align: left; white-space: nowrap;
        }
        .admin-table td {
            padding: 9px 10px; border-bottom: 1px solid #2b2b2b;
            vertical-align: middle;
        }
        .admin-table tr:hover td { background: #1a1a1a; }

        .badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-active { background: #003a00; color: #66dd66; border: 1px solid #44bb44; }
        .badge-pending { background: #3a2d00; color: #f7c600; border: 1px solid #f7c600; }
        .badge-valid { background: #003a00; color: #66dd66; border: 1px solid #44bb44; }
        .badge-notplayed{ background: #1c1c1c; color: #aaa;    border: 1px solid #444; }

        .btn-sm {
            padding: 4px 10px;
            font-size: 12px;
            font-weight: bold;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        .btn-green { background: #44bb44; color: black; }
        .btn-red { background: #cc3333; color: white; }
        .btn-yellow { background: #f7c600; color: black; }

        .success-box {
            background: #003a00; border: 1px solid #44bb44;
            border-radius: 6px; padding: 12px 16px;
            margin-bottom: 16px; color: #66dd66;
        }

        .schedule-info {
            background: #1c1c1c;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
            font-size: 14px;
            line-height: 1.8;
        }
        .schedule-info strong { color: #f7c600; }

        .danger-zone {
            background: #2a0000;
            border: 1px solid #cc3333;
            border-radius: 8px;
            padding: 14px 16px;
            margin-top: 16px;
        }
        .danger-zone p { color: #ff8888; font-size: 13px; margin: 0 0 10px 0; }

        .match-sheet-link { color: #f7c600; font-size: 12px; }

        @media (max-width: 600px) {
            .admin-table { font-size: 11px; }
            .admin-table th, .admin-table td { padding: 6px 5px; }
        }
    </style>
</head>
<body>

<header><h1>Admin Panel</h1></header>

<nav>
    <a href="index.php">Αρχική</a>
    <a href="clubs.php">Ομάδες</a>
    <a href="matches.php">Αγώνες</a>
    <a href="table.php">Βαθμολογία</a>
    <a href="admin.php" style="color:#f7c600;">Admin Panel</a>
    <a href="profile.php">Προφίλ</a>
    <a href="logout.php">Έξοδος</a>
</nav>

<div class="container">

    <?php if ($success_msg): ?>
        <div class="success-box"><?= $success_msg ?></div>
    <?php endif; ?>

    <div class="admin-tabs">
        <a href="#" class="tab-btn active" onclick="showSection('users', this)">Χρήστες</a>
        <a href="#" class="tab-btn" onclick="showSection('matches', this)">Αγώνες</a>
        <a href="#" class="tab-btn" onclick="showSection('schedule', this)">Κλήρωση</a>
    </div>

    <div id="section-users" class="section-block visible">
        <div class="card">
            <h2 style="color:#f7c600; margin-top:0;">Διαχείριση Χρηστών</h2>

            <form method="GET" action="admin.php">
                <input type="hidden" name="tab" value="users">
                <div class="filter-bar">
                    <label>Κατηγορία:</label>
                    <select name="filter_role">
                        <option value="all" <?= $filter_role==='all' ? 'selected':'' ?>>Όλοι</option>
                        <option value="club_admin" <?= $filter_role==='club_admin' ? 'selected':'' ?>>Διαχειριστές Συλλόγου</option>
                        <option value="referee" <?= $filter_role==='referee' ? 'selected':'' ?>>Διαιτητές</option>
                    </select>

                    <label>Κατάσταση:</label>
                    <select name="filter_status">
                        <option value="all" <?= $filter_status==='all' ? 'selected':'' ?>>Όλες</option>
                        <option value="pending"<?= $filter_status==='pending' ? 'selected':'' ?>>Pending</option>                        
                        <option value="active" <?= $filter_status==='active' ? 'selected':'' ?>>Active</option>
                    </select>

                    <input type="hidden" name="filter_match" value="<?= htmlspecialchars($filter_match) ?>">
                    <button type="submit">Εφαρμογή Φίλτρου</button>
                </div>
            </form>

            <div class="table-container">
                <table class="admin-table">
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Ονοματεπώνυμο</th>
                        <th>Email</th>
                        <th>Τηλέφωνο</th>
                        <th>Ρόλος</th>
                        <th>Κατάσταση</th>
                        <th>Ενέργειες</th>
                    </tr>
                    <?php
                    $role_labels = ['club_admin' => 'Διαχ. Συλλόγου', 'referee' => 'Διαιτητής'];
                    $i = 1;
                    $con2 = mysqli_connect($host, $db_user, $db_pass);
                    mysqli_select_db($con2, $db);
                    mysqli_set_charset($con2, "utf8");
                    $q_users2 = mysqli_query($con2, "SELECT * FROM user WHERE $where_sql ORDER BY status ASC, role ASC, last_name ASC");
                    while ($u = mysqli_fetch_assoc($q_users2)):
                    ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                        <td><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                        <td><?= $role_labels[$u['role']] ?? $u['role'] ?></td>
                        <td>
                            <span class="badge badge-<?= $u['status'] ?>">
                                <?= $u['status'] === 'active' ? 'Active' : 'Pending' ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($u['status'] === 'pending'): ?>
                                <form method="POST" action="admin.php?filter_role=<?= $filter_role ?>&filter_status=<?= $filter_status ?>&filter_match=<?= $filter_match ?>" style="display:inline;">
                                    <input type="hidden" name="action" value="activate_user">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn-sm btn-green" onclick="return confirm('Ενεργοποίηση χρήστη <?= htmlspecialchars($u['username']) ?>;')">Ενεργοποίηση</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" action="admin.php?filter_role=<?= $filter_role ?>&filter_status=<?= $filter_status ?>&filter_match=<?= $filter_match ?>" style="display:inline;">
                                    <input type="hidden" name="action" value="deactivate_user">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn-sm btn-red" onclick="return confirm('Απενεργοποίηση χρήστη <?= htmlspecialchars($u['username']) ?>;')">Απενεργοποίηση</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php mysqli_close($con2); ?>
                </table>
            </div>
        </div>
    </div>

    <div id="section-matches" class="section-block">
        <div class="card">
            <h2 style="color:#f7c600; margin-top:0;">Διαχείριση Αγώνων</h2>

            <form method="GET" action="admin.php">
                <input type="hidden" name="tab" value="matches">
                <div class="filter-bar">
                    <label>Εμφάνιση:</label>
                    <select name="filter_match">
                        <option value="all" <?= $filter_match==='all' ? 'selected':'' ?>>Όλοι οι αγώνες</option>
                        <option value="valid" <?= $filter_match==='valid' ? 'selected':'' ?>>Έγκυροι (valid)</option>
                        <option value="pending" <?= $filter_match==='pending' ? 'selected':'' ?>>Αναμονή έγκρισης (pending)</option>
                        <option value="not_played"<?= $filter_match==='not_played'? 'selected':'' ?>>Αδιεξάγωτοι</option>
                    </select>

                    <input type="hidden" name="filter_role" value="<?= htmlspecialchars($filter_role) ?>">
                    <input type="hidden" name="filter_status" value="<?= htmlspecialchars($filter_status) ?>">
                    <button type="submit">Εφαρμογή Φίλτρου</button>
                </div>
            </form>

            <div class="table-container">
                <table class="admin-table">
                    <tr>
                        <th>Αγ/κή</th>
                        <th>Ημ/νία</th>
                        <th>Γηπεδούχος</th>
                        <th>Σκορ</th>
                        <th>Φιλοξ/μενος</th>
                        <th>Διαιτητής</th>
                        <th>Φύλλο</th>
                        <th>Κατάσταση</th>
                        <th>Ενέργειες</th>
                    </tr>
                    <?php
                    $con3 = mysqli_connect($host, $db_user, $db_pass);
                    mysqli_select_db($con3, $db);
                    mysqli_set_charset($con3, "utf8");
                    $q_matches2 = mysqli_query($con3, "
                        SELECT m.*,
                               th.name AS home_name,
                               ta.name AS away_name,
                               md.number AS matchday_number,
                               u.username AS referee_username,
                               u.first_name AS referee_fn,
                               u.last_name  AS referee_ln
                        FROM `match` m
                        JOIN team th ON th.team_id = m.home_team_id
                        JOIN team ta ON ta.team_id = m.away_team_id
                        JOIN matchday md ON md.matchday_id = m.matchday_id
                        LEFT JOIN user u ON u.user_id = m.referee_id
                        $match_where
                        ORDER BY md.number ASC, m.date ASC
                    ");
                    while ($m = mysqli_fetch_assoc($q_matches2)):
                        $score_str = '-';
                        $sets_str  = '';
                        if ($m['home_score'] && $m['away_score']) {
                            $hp_arr = explode(',', $m['home_score']);
                            $ap_arr = explode(',', $m['away_score']);
                            $hs = 0; $as_ = 0;
                            $sets_parts = [];
                            foreach ($hp_arr as $idx => $hp) {
                                $ap = (int)($ap_arr[$idx] ?? 0);
                                if ((int)$hp > $ap) $hs++; else $as_++;
                                $sets_parts[] = "$hp-$ap";
                            }
                            $score_str = "$hs - $as_";
                            $sets_str = implode(', ', $sets_parts);
                        }
                    ?>
                    <tr>
                        <td style="text-align:center; font-weight:bold; color:#f7c600;"><?= $m['matchday_number'] ?></td>
                        <td><?= $m['date'] && $m['date'] !== '0000-00-00' ? date('d/m/Y', strtotime($m['date'])) : 'ΤΒΑ' ?></td>
                        <td><?= htmlspecialchars($m['home_name']) ?></td>
                        <td style="text-align:center;">
                            <strong><?= $score_str ?></strong>
                            <?php if ($sets_str): ?><br><small style="color:#aaa; font-size:10px;"><?= $sets_str ?></small><?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($m['away_name']) ?></td>
                        <td>
                            <?php if ($m['referee_fn']): ?>
                                <?= htmlspecialchars($m['referee_fn'] . ' ' . $m['referee_ln']) ?>
                                <br><small style="color:#888;"><?= htmlspecialchars($m['referee_username']) ?></small>
                            <?php else: ?>
                                <span style="color:#555;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($m['match_sheet'])): ?>
                                <a href="<?= htmlspecialchars($m['match_sheet']) ?>" target="_blank" class="match-sheet-link">Προβολή</a>
                            <?php else: ?>
                                <span style="color:#555; font-size:11px;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $badge_map = ['valid'=>'valid','pending'=>'pending','not_played'=>'notplayed'];
                            $label_map = ['valid'=>'Valid','pending'=>'Pending','not_played'=>'Αδιεξ.'];
                            $bk = $badge_map[$m['status']] ?? 'notplayed';
                            $bl = $label_map[$m['status']] ?? $m['status'];
                            ?>
                            <span class="badge badge-<?= $bk ?>"><?= $bl ?></span>
                        </td>
                        <td>
                            <?php if ($m['status'] === 'pending'): ?>
                                <form method="POST" action="admin.php?filter_role=<?= $filter_role ?>&filter_status=<?= $filter_status ?>&filter_match=<?= $filter_match ?>" style="display:inline;">
                                    <input type="hidden" name="action" value="validate_match">
                                    <input type="hidden" name="match_id" value="<?= $m['match_id'] ?>">
                                    <button type="submit" class="btn-sm btn-green" onclick="return confirm('Επικύρωση αποτελέσματος;')">Επικύρωση</button>
                                </form>
                                <form method="POST" action="admin.php?filter_role=<?= $filter_role ?>&filter_status=<?= $filter_status ?>&filter_match=<?= $filter_match ?>" style="display:inline;">
                                    <input type="hidden" name="action" value="reject_match">
                                    <input type="hidden" name="match_id" value="<?= $m['match_id'] ?>">
                                    <button type="submit" class="btn-sm btn-red" onclick="return confirm('Απόρριψη αποτελέσματος;')">Απόρριψη</button>
                                </form>
                            <?php else: ?>
                                <span style="color:#555; font-size:11px;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php mysqli_close($con3); ?>
                </table>
            </div>
        </div>
    </div>
    
    <div id = "section-schedule" class="section-block">
        <div class = "card">
            <h2 style = "color:#f7c600; margin-top:0;">Αυτόματη Κλήρωση Πρωταθλήματος</h2>

            <?php
            $con4 = mysqli_connect($host, $db_user, $db_pass);
            mysqli_select_db($con4, $db);
            $q_tc = mysqli_query($con4, "SELECT COUNT(*) AS cnt FROM team");
            $tc = mysqli_fetch_assoc($q_tc)['cnt'];
            $rounds_total = ($tc >= 2 && $tc % 2 === 0) ? 2 * ($tc - 1) : null;
            $matches_per_round = $tc / 2;
            $total_matches = $rounds_total ? $rounds_total * $matches_per_round : null;
            mysqli_close($con4);
            ?>

            <div class = "schedule-info">
                <strong>Καταχωρημένες ομάδες:</strong> <?= $tc ?><br>
                <?php if ($rounds_total): ?>
                    <strong>Αγωνιστικές που θα δημιουργηθούν:</strong> <?= $rounds_total ?> (<?= $tc-1 ?> εντός + <?= $tc-1 ?> εκτός έδρας)<br>
                    <strong>Συνολικοί αγώνες:</strong> <?= $total_matches ?><br>
                    <strong>Αγώνες ανά αγωνιστική:</strong> <?= $matches_per_round ?>
                <?php else: ?>
                    <span style="color:#ff6666;">Χρειάζονται άρτιος αριθμός ομάδων (≥2) για να δημιουργηθεί κλήρωση.</span>
                <?php endif; ?>
            </div>

            <?php if ($rounds_total): ?>
            <div class="danger-zone">
                <div class="warning-box">
                    <strong>Προσοχή!</strong><br>
                    Θα δημιουργηθεί νέο πρόγραμμα αγώνων.<br>
                    Όλοι οι αγώνες που δεν έχουν παιχτεί θα διαγραφούν.<br>
                    Οι ολοκληρωμένοι αγώνες θα παραμείνουν.<br><br>
                    Είστε σίγουροι;
                </div>
                <form method="POST" action="admin.php?tab=schedule&filter_role=<?= $filter_role ?>&filter_status=<?= $filter_status ?>&filter_match=<?= $filter_match ?>">
                    <input type="hidden" name="action" value="generate_schedule">
                    <button type="submit" class="submit" onclick="return confirm('Είσαι σίγουρος; Θα διαγραφούν όλοι οι αγώνες χωρίς αποτέλεσμα και θα δημιουργηθεί νέο πρόγραμμα.')">
                        Δημιουργία Κλήρωσης
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<footer><p>&copy; 2025 Volleyball League</p></footer>

<script>
function showSection(name, el) {
    document.querySelectorAll('.section-block').forEach(s => s.classList.remove('visible'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('section-' + name).classList.add('visible');
    el.classList.add('active');
    return false;
}

const urlParams = new URLSearchParams(window.location.search);
const tab = urlParams.get('tab');
if (tab) {
    const btn = document.querySelector('[onclick*="' + tab + '"]');
    if (btn) showSection(tab, btn);
}
</script>

</body>
</html>