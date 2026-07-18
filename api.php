<?php
header('Content-Type: application/json; charset=utf-8');

$host    = 'localhost';
$db      = 'volleyball_db';
$db_user = 'root';
$db_pass = '';

$con = mysqli_connect($host, $db_user, $db_pass);
mysqli_select_db($con, $db);
mysqli_set_charset($con, 'utf8');

$method   = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? '';
$id       = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_players($con, $team_id) {
    $tid = (int)$team_id;
    $q = mysqli_query($con, "
        SELECT player_id, jersey_number, first_name, last_name,
               position, height, birthdate
        FROM player
        WHERE team_id = '$tid'
        ORDER BY jersey_number ASC
        LIMIT 12
    ");
    $players = [];
    while ($p = mysqli_fetch_assoc($q)) $players[] = $p;
    return $players;
}

function get_team($con, $team_id) {
    $tid = (int)$team_id;
    $q = mysqli_query($con, "
        SELECT t.team_id, t.name,
               tp.coach, tp.site_url, tp.logo, tp.photo,
               tp.trainer, tp.physiotherapist, tp.manager,
               tp.statistician, tp.video_url
        FROM team t
        LEFT JOIN team_profile tp ON tp.team_id = t.team_id
        WHERE t.team_id = '$tid'
    ");
    return mysqli_fetch_assoc($q);
}

if ($resource !== 'clubs') {
    respond(['error' => 'Άγνωστο endpoint.'], 404);
}

if ($method === 'GET') {

    if ($id !== null) {
        $team = get_team($con, $id);
        if (!$team) respond(['error' => 'Ομάδα δεν βρέθηκε.'], 404);
        $team['players'] = get_players($con, $id);
        respond($team);

    } else {
        $q = mysqli_query($con, "
            SELECT t.team_id, t.name,
                   tp.coach, tp.site_url, tp.logo, tp.photo,
                   tp.trainer, tp.physiotherapist, tp.manager,
                   tp.statistician, tp.video_url
            FROM team t
            LEFT JOIN team_profile tp ON tp.team_id = t.team_id
            ORDER BY t.name ASC
        ");
        $teams = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $row['players'] = get_players($con, $row['team_id']);
            $teams[] = $row;
        }
        respond($teams);
    }
}

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);

    $name  = trim($body['name']  ?? '');
    $coach = trim($body['coach'] ?? '');

    if (!$name)  respond(['error' => 'Το πεδίο name είναι υποχρεωτικό.'], 400);
    if (!$coach) respond(['error' => 'Το πεδίο coach είναι υποχρεωτικό.'], 400);

    $name_c  = mysqli_real_escape_string($con, $name);
    $coach_c = mysqli_real_escape_string($con, $coach);
    $site    = mysqli_real_escape_string($con, $body['site_url']        ?? '');
    $trainer = mysqli_real_escape_string($con, $body['trainer']         ?? '');
    $physio  = mysqli_real_escape_string($con, $body['physiotherapist'] ?? '');
    $manager = mysqli_real_escape_string($con, $body['manager']         ?? '');
    $stats   = mysqli_real_escape_string($con, $body['statistician']    ?? '');

    mysqli_query($con, "INSERT INTO team (name) VALUES ('$name_c')");
    $team_id = mysqli_insert_id($con);

    mysqli_query($con, "
        INSERT INTO team_profile (team_id, coach, site_url, trainer, physiotherapist, manager, statistician)
        VALUES ('$team_id', '$coach_c', '$site', '$trainer', '$physio', '$manager', '$stats')
    ");

    $players = $body['players'] ?? [];
    if (is_array($players) && count($players) > 0) {
        foreach (array_slice($players, 0, 12) as $p) {
            $jn  = mysqli_real_escape_string($con, $p['jersey_number'] ?? '');
            $fn  = mysqli_real_escape_string($con, $p['first_name']    ?? '');
            $ln  = mysqli_real_escape_string($con, $p['last_name']     ?? '');
            $pos = mysqli_real_escape_string($con, $p['position']      ?? '');
            $ht  = mysqli_real_escape_string($con, $p['height']        ?? '');
            $bd  = mysqli_real_escape_string($con, $p['birthdate']     ?? '');
            mysqli_query($con, "
                INSERT INTO player (team_id, jersey_number, first_name, last_name, position, height, birthdate)
                VALUES ('$team_id', '$jn', '$fn', '$ln', '$pos', '$ht', '$bd')
            ");
        }
    }

    respond(['message' => 'Η ομάδα δημιουργήθηκε.', 'team_id' => $team_id], 201);
}

if ($method === 'PUT') {
    if ($id === null) respond(['error' => 'Απαιτείται id ομάδας.'], 400);

    $team = get_team($con, $id);
    if (!$team) respond(['error' => 'Ομάδα δεν βρέθηκε.'], 404);

    $body = json_decode(file_get_contents('php://input'), true);
    if (empty($body)) respond(['error' => 'Δεν δόθηκαν στοιχεία για ενημέρωση.'], 400);

    if (!empty($body['name'])) {
        $name_c = mysqli_real_escape_string($con, $body['name']);
        mysqli_query($con, "UPDATE team SET name='$name_c' WHERE team_id='$id'");
    }

    $prof_fields = ['coach', 'site_url', 'trainer', 'physiotherapist', 'manager', 'statistician'];
    $prof_updates = [];
    foreach ($prof_fields as $field) {
        if (isset($body[$field])) {
            $val = mysqli_real_escape_string($con, $body[$field]);
            $prof_updates[] = "$field='$val'";
        }
    }
    if (!empty($prof_updates)) {
        mysqli_query($con, "UPDATE team_profile SET " . implode(', ', $prof_updates) . " WHERE team_id='$id'");
    }

    respond(['message' => 'Η ομάδα ενημερώθηκε επιτυχώς.', 'team_id' => $id]);
}

if ($method === 'DELETE') {
    if ($id === null) respond(['error' => 'Απαιτείται id ομάδας.'], 400);

    $team = get_team($con, $id);
    if (!$team) respond(['error' => 'Ομάδα δεν βρέθηκε.'], 404);

    mysqli_query($con, "DELETE FROM team WHERE team_id='$id'");
    respond(['message' => 'Η ομάδα διαγράφηκε επιτυχώς.', 'team_id' => $id]);
}

respond(['error' => 'Μέθοδος δεν υποστηρίζεται.'], 405);
?>