<?php
    session_start();
?>

<!DOCTYPE html>
<html>
    
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ΑΕΚ Volley League</title>
        <link rel="stylesheet" href="styles/style.css">
        <link rel="icon" type="image/png" href="media/aek.jpg">
    </head>

    <body>

        <header>
            <h1>ΑΕΚ Volley League</h1>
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
                <h2>Καλώς ήρθατε στην ΑΕΚ Volley League</h2>
                <p>
                    Η ΑΕΚ αποτελεί μία από τις κορυφαίες ομάδες του ελληνικού γυναικείου βόλεϊ.
                    Εδώ θα βρείτε πληροφορίες για την ομάδα, τους αγώνες και τη βαθμολογία.
                </p>

            </div>

            <div class="image-row">
                <img src="media/aek1.jpg" class="team-photo" alt="AEK Team">
                <img src="media/aek2.jpg" class="team-photo" alt="AEK Action">
            </div>

        </div>

        <footer>
            <p>&copy 2025 Volleyball League</p>
        </footer>

    </body>

</html>