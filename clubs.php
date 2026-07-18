<?php
    session_start();

    $host = 'localhost';
    $db = 'volleyball_db';
    $db_user = 'root';
    $db_pass = '';

    $con = mysqli_connect($host, $db_user, $db_pass);
    mysqli_select_db($con, $db);
    mysqli_set_charset($con, "utf8");

    $q_teams = mysqli_query($con, "
        SELECT t.team_id, t.name,
               tp.logo, tp.photo, tp.coach, tp.trainer,
               tp.physiotherapist, tp.manager, tp.statistician,
               tp.site_url, tp.video_url
        FROM team t
        LEFT JOIN team_profile tp ON tp.team_id = t.team_id
        ORDER BY t.name ASC
    ");
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Προφίλ Ομάδων</title>
    <link rel="stylesheet" href="styles/style.css">
    <link rel="icon" type="image/png" href="media/aek.jpg">
</head>

<body>

    <header>
        <h1>Προφίλ Ομάδων</h1>
    </header>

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

        <?php if (mysqli_num_rows($q_teams) === 0): ?>
            <div class="card">
                <p style="text-align:center; color:#aaa;">Δεν υπάρχουν ομάδες στο πρωτάθλημα ακόμα.</p>
            </div>
        <?php endif; ?>

        <?php while ($team = mysqli_fetch_assoc($q_teams)): ?>

            <div class="card">
                <h2><?= htmlspecialchars($team['name']) ?></h2>

                <div class="top-section">

                    <div class="left-side">

                        <?php if (!empty($team['logo'])): ?>
                            <img src="<?= htmlspecialchars($team['logo']) ?>" class="main-logo" alt="Logo <?= htmlspecialchars($team['name']) ?>">
                        <?php endif; ?>

                        <?php if (!empty($team['site_url'])): ?>
                            <p><a href="<?= htmlspecialchars($team['site_url']) ?>" target="_blank">Επίσημο site</a></p>
                        <?php endif; ?>

                        <h3 class="section-title">Προσωπικό:</h3>

                        <?php if (!empty($team['coach'])): ?>
                            <p><b>Προπονητής:</b> <?= htmlspecialchars($team['coach']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($team['trainer'])): ?>
                            <p><b>Γυμναστής:</b> <?= htmlspecialchars($team['trainer']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($team['physiotherapist'])): ?>
                            <p><b>Φυσικοθεραπευτής:</b> <?= htmlspecialchars($team['physiotherapist']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($team['manager'])): ?>
                            <p><b>Έφορος:</b> <?= htmlspecialchars($team['manager']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($team['statistician'])): ?>
                            <p><b>Στατιστικολόγος:</b> <?= htmlspecialchars($team['statistician']) ?></p>
                        <?php endif; ?>

                    </div>

                    <div class="right-side">
                        <?php if (!empty($team['photo'])): ?>
                            <img src="<?= htmlspecialchars($team['photo']) ?>" class="team-side" alt="Φωτογραφία <?= htmlspecialchars($team['name']) ?>">
                        <?php endif; ?>
                    </div>

                </div>

                <?php
                $team_id  = (int)$team['team_id'];
                $q_players = mysqli_query($con, "
                    SELECT * FROM player
                    WHERE team_id = '$team_id'
                    ORDER BY jersey_number ASC
                ");
                ?>

                <?php if (mysqli_num_rows($q_players) > 0): ?>
                    <h3 class="section-title">Παίκτριες:</h3>
                    <div class="table-container">
                        <table>
                            <tr>
                                <th>#</th>
                                <th>Όνομα</th>
                                <th>Επίθετο</th>
                                <th>Θέση</th>
                                <th>Φανέλα</th>
                                <th>Ύψος</th>
                                <th>Γέννηση</th>
                            </tr>
                            <?php
                            $i = 1;
                            while ($player = mysqli_fetch_assoc($q_players)):
                                $bdt = '';
                                if (!empty($player['birthdate']) && $player['birthdate'] !== '0000-00-00') {
                                    $bdt = date('d/m/Y', strtotime($player['birthdate']));
                                }
                                $height = '';
                                if (!empty($player['height'])) {
                                    $height = number_format((float)$player['height'], 2);
                                }
                            ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><?= htmlspecialchars($player['first_name']) ?></td>
                                <td><?= htmlspecialchars($player['last_name']) ?></td>
                                <td><?= htmlspecialchars($player['position']) ?></td>
                                <td><?= htmlspecialchars($player['jersey_number']) ?></td>
                                <td><?= $height ?></td>
                                <td><?= $bdt ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if (!empty($team['video_url'])): ?>
                    <h3 class="section-title">Βίντεο:</h3>
                    <video width="100%" height="300" controls>
                        <source src="<?= htmlspecialchars($team['video_url']) ?>" type="video/mp4">
                    </video>
                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    </div>

    <?php mysqli_close($con); ?>

</body>
</html>