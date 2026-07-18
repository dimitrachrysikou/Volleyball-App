<?php
    session_start();
?>

<!DOCTYPE html>
<html>
    
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Βαθμολογία</title>
        <link rel="stylesheet" href="styles/style.css">
        <link rel="icon" type="image/png" href="media/aek.jpg">
    </head>

    <body>

        <header>
            <h1>Βαθμολογία</h1>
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
            <div class="card">
                <div class="table-container">
                <table class="standings">

                    <tr>
                        <th>#</th>
                        <th>Ομάδα</th>
                        <th>Βαθμοί</th>
                        <th>Αγώνες</th>
                        <th>Νίκες</th>
                        <th>Ήττες</th>
                        <th>Σετ υπέρ</th>
                        <th>Σετ κατά</th>
                    </tr>

                <?php
                $con = mysqli_connect('localhost', 'root', '', 'volleyball_db');
                mysqli_select_db($con, 'volleyball_db');
                mysqli_set_charset($con, "utf8");

                $q_max = mysqli_query($con, "SELECT MAX(matchday_id) as max_md FROM standing WHERE points > 0");
                $max_row = mysqli_fetch_assoc($q_max);
                $max_matchday = $max_row['max_md'] ?? 1;

                $q = mysqli_query($con, "
                    SELECT 
                        t.team_id,
                        t.name,
                        tp.logo,
                        SUM(s.points) as points,
                        COUNT(DISTINCT s.matchday_id) as agwnes,
                        SUM(s.wins) as wins,
                        SUM(s.losses) as losses,
                        SUM(s.sets_for) as sets_for,
                        SUM(s.sets_against) as sets_against
                    FROM team t
                    LEFT JOIN standing s ON s.team_id = t.team_id
                    LEFT JOIN team_profile tp ON tp.team_id = t.team_id
                    GROUP BY t.team_id
                    ORDER BY points DESC, wins DESC, sets_for DESC
                ");

                $rank = 1;
                while ($row = mysqli_fetch_assoc($q)) {
                    $matches = $row['wins'] + $row['losses'];
                ?>
                <tr>
                    <td><?= $rank++ ?></td>
                    <td class="team">
                        <?php if (!empty($row['logo'])): ?>
                            <img src="<?= htmlspecialchars($row['logo']) ?>" class="logo">
                        <?php endif; ?>
                        <?= htmlspecialchars($row['name']) ?>
                    </td>
                    <td><?= $row['points'] ?></td>
                    <td><?= $matches ?></td>
                    <td><?= $row['wins'] ?></td>
                    <td><?= $row['losses'] ?></td>
                    <td><?= $row['sets_for'] ?></td>
                    <td><?= $row['sets_against'] ?></td>
                </tr>
                <?php } ?>

                </table>
                </div>
            </div>

        </div>

    </body>

</html>