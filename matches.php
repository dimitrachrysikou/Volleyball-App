<?php
session_start();

$host = 'localhost';
$db = 'volleyball_db';
$db_user = 'root';
$db_pass = '';

$con = mysqli_connect($host, $db_user, $db_pass);
mysqli_select_db($con, $db);
mysqli_set_charset($con, "utf8");

$q_matchdays = mysqli_query($con, "SELECT * FROM matchday ORDER BY number ASC");
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Αγώνες</title>
    <link rel="stylesheet" href="styles/style.css">
    <link rel="icon" type="image/png" href="media/aek.jpg">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
        }
        .modal-content {
            background-color: #1c1c1c;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #f7c600;
            width: 300px;
            border-radius: 8px;
            color: white;
        }
        .close {
            color: #f7c600;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: white;
        }
        .modal-content h2 {
            color: #f7c600;
            margin-top: 0;
        }
        .modal-content input[type="date"]  {
            width: 100%;
            padding: 8px;
            margin: 10px 0;
            background: #111;
            color: white;
            border: 1px solid #333;
            border-radius: 4px;
            box-sizing: border-box;
            color-scheme: dark;
        }
        .modal-content button {
            background: #f7c600;
            color: black;
            padding: 8px 15px;
            margin-right: 5px;
            cursor: pointer;
            border: none;
            border-radius: 4px;
            font-weight: bold;
        }
        .modal-content button:hover {
            background: #ffdd00;
        }
        .edit-date-btn {
            background: #f7c600;
            color: black;
            padding: 4px 8px;
            margin-left: 10px;
            cursor: pointer;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        .edit-date-btn:hover {
            background: #ffdd00;
        }
    </style>
</head>

<body>

<header>
    <div class="header-container">
        <h1>Αγώνες</h1>
    </div>
</header>

<nav>
    <a href="index.php">Αρχική</a>
    <a href="clubs.php">Ομάδες</a>
    <a href="matches.php" style="color:#f7c600;">Αγώνες</a>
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

    <div class="matches">

    <?php
    $has_content = false;

    if (mysqli_num_rows($q_matchdays) > 0):
        while ($matchday = mysqli_fetch_assoc($q_matchdays)):
            $md_id = (int)$matchday['matchday_id'];
            $md_number = (int)$matchday['number'];

            $q_matches = mysqli_query($con, "
                SELECT m.*,
                       th.name AS home_name,
                       ta.name AS away_name,
                       tph.logo AS home_logo,
                       tpa.logo AS away_logo
                FROM `match` m
                JOIN team th ON th.team_id = m.home_team_id
                JOIN team ta ON ta.team_id = m.away_team_id
                LEFT JOIN team_profile tph ON tph.team_id = m.home_team_id
                LEFT JOIN team_profile tpa ON tpa.team_id = m.away_team_id
                WHERE m.matchday_id = '$md_id'
                ORDER BY m.date ASC, m.match_id ASC
            ");

            if (mysqli_num_rows($q_matches) == 0) continue;
            $has_content = true;
    ?>
        <div class="round"><?= $md_number ?>η αγωνιστική</div>

        <?php while ($m = mysqli_fetch_assoc($q_matches)): ?>

        <div class="match">
            <div class="match-info">
                <?php if ($m['date'] && $m['date'] !== '0000-00-00'): ?>
                    <?= date('d/m/Y', strtotime($m['date'])) ?>
                    <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'referee' || $_SESSION['role'] === 'admin')): ?>
                        <button class="edit-date-btn" onclick="openModal(<?= $m['match_id'] ?>, '<?= $m['date'] ?>')">Αλλαγή</button>
                    <?php endif; ?>
                <?php else: ?>
                    Ημ/νία ΤΒΑ
                    <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'referee' || $_SESSION['role'] === 'admin')): ?>
                        <button class="edit-date-btn" onclick="openModal(<?= $m['match_id'] ?>, '')">Ορίστε</button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="teams">
                <div class="team">
                    <?php if (!empty($m['home_logo'])): ?>
                        <img src="<?= htmlspecialchars($m['home_logo']) ?>"
                             alt="<?= htmlspecialchars($m['home_name']) ?>">
                    <?php endif; ?>
                    <?= htmlspecialchars($m['home_name']) ?>
                </div>

                <div class="score">
                    <?php if ($m['status'] === 'valid' || $m['status'] === 'pending'): ?>
                        <?php
                        $home_pts = explode(',', $m['home_score']);
                        $away_pts = explode(',', $m['away_score']);
                        $home_sets = 0; $away_sets = 0;
                        foreach ($home_pts as $idx => $hp) {
                            $ap = $away_pts[$idx] ?? 0;
                            if ((int)$hp > (int)$ap) $home_sets++;
                            else $away_sets++;
                        }
                        echo "$home_sets - $away_sets";
                        ?>
                        <?php if ($m['status'] === 'pending'): ?>
                            <br><small style="font-size:10px; color:#f7c600;">(αναμονή έγκρισης)</small>
                        <?php endif; ?>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </div>

                <div class="team">
                    <?= htmlspecialchars($m['away_name']) ?>
                    <?php if (!empty($m['away_logo'])): ?>
                        <img src="<?= htmlspecialchars($m['away_logo']) ?>"
                             alt="<?= htmlspecialchars($m['away_name']) ?>">
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($m['status'] === 'valid' || $m['status'] === 'pending'): ?>
                <?php
                $home_pts = explode(',', $m['home_score']);
                $away_pts = explode(',', $m['away_score']);
                $sets_str = [];
                foreach ($home_pts as $idx => $hp) {
                    $ap = $away_pts[$idx] ?? 0;
                    $sets_str[] = "$hp-$ap";
                }
                ?>
                <div class="sets"><?= implode(', ', $sets_str) ?></div>
            <?php endif; ?>

            <div class="actions">
                <?php if ($m['status'] === 'valid'): ?>
                    <span style="color:#44bb44; font-size:13px;">Ολοκληρώθηκε</span>
                <?php elseif ($m['status'] === 'pending'): ?>
                    <span style="color:#f7c600; font-size:13px;">Αναμονή έγκρισης</span>
                <?php else: ?>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'referee'): ?>
                        <a href="add_result.php?match_id=<?= $m['match_id'] ?>">
                            <input type="button" class="submit2" value="Add result">
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

        </div>

        <?php endwhile; ?>

    <?php endwhile; ?>
    <?php endif; ?>

    <?php if (!$has_content): ?>
        <div class="card" style="text-align:center; color:#aaa; padding:30px;">
            Δεν έχει οριστεί πρόγραμμα αγώνων ακόμα.
        </div>
    <?php endif; ?>

    </div>

</div>

<div id="dateModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2>Ορισμός Ημερομηνίας</h2>
        <input type="date" id="dateInput" placeholder="Επιλέξτε ημερομηνία">
        <br>
        <button onclick="saveDate()">Αποθήκευση</button>
        <button onclick="closeModal()" style="background: #666;">Ακύρωση</button>
    </div>
</div>

<script>
let currentMatchId = null;

function openModal(matchId, currentDate) {
    currentMatchId = matchId;
    document.getElementById("dateInput").value = currentDate;
    document.getElementById("dateModal").style.display = "block";
}

function closeModal() {
    document.getElementById("dateModal").style.display = "none";
    currentMatchId = null;
}

function saveDate() {
    const dateValue = document.getElementById("dateInput").value;
    
    if (!dateValue) {
        alert("Παρακαλώ επιλέξτε ημερομηνία");
        return;
    }
    
    fetch('update_matchdate.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'match_id=' + currentMatchId + '&date=' + dateValue
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert("Ημερομηνία ενημερώθηκε!");
            location.reload();
        } else {
            alert("Σφάλμα: " + data.message);
        }
    })
    .catch(error => alert("Σφάλμα σύνδεσης: " + error));
}

window.onclick = function(event) {
    const modal = document.getElementById("dateModal");
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>

<?php mysqli_close($con); ?>

<footer>
    <p>&copy; 2025 Volleyball League</p>
</footer>

</body>
</html>