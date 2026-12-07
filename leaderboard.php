<?php
require_once "db.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$currentUserId = $isLoggedIn ? (int)$_SESSION["user_id"] : 0;
$username = $_SESSION["username"] ?? "";

$selectedGameId = isset($_GET["game_id"])
    ? (int)$_GET["game_id"]
    : 0;

// Games list for filter dropdown
$games = [];

$gamesResult = $conn->query(
    "SELECT id, title FROM games ORDER BY id ASC"
);

if ($gamesResult) {
    while ($row = $gamesResult->fetch_assoc()) {
        $games[] = $row;
    }
}

// Fetch leaderboard scores
if ($selectedGameId > 0) {

    $sql = "
        SELECT
            hs.user_id,
            u.username,
            g.title AS game_title,
            MAX(hs.score) AS best_score,
            MAX(hs.created_at) AS last_played
        FROM high_scores hs
        JOIN users u ON hs.user_id = u.user_id
        JOIN games g ON hs.game_id = g.id
        WHERE hs.game_id = ?
        GROUP BY hs.user_id, hs.game_id,
                 u.username, g.title
        ORDER BY best_score DESC, last_played ASC
        LIMIT 20
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selectedGameId);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $sql = "
        SELECT
            hs.user_id,
            u.username,
            g.title AS game_title,
            MAX(hs.score) AS best_score,
            MAX(hs.created_at) AS last_played
        FROM high_scores hs
        JOIN users u ON hs.user_id = u.user_id
        JOIN games g ON hs.game_id = g.id
        GROUP BY hs.user_id, hs.game_id,
                 u.username, g.title
        ORDER BY best_score DESC, last_played ASC
        LIMIT 20
    ";

    $result = $conn->query($sql);
}

// Store scores & find current user's top rank
$scores = [];
$myRank = null;

if ($result) {
    $pos = 1;
    while ($row = $result->fetch_assoc()) {
        $row["rank"] = $pos;
        if ($isLoggedIn && (int)$row["user_id"] === $currentUserId && $myRank === null) {
            $myRank = $pos;
        }
        $scores[] = $row;
        $pos++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Leaderboard - My Gaming Zone</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #101020;
            color: white;
            font-family: Arial, sans-serif;
        }

        header {
            background: #1b1b35;
            padding: 16px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        header h1 {
            color: #00eaff;
            margin: 0;
            font-size: 22px;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .nav-user {
            color: #00eaff;
            font-weight: bold;
            font-size: 14px;
        }

        .btn {
            display: inline-block;
            padding: 10px 18px;
            background: #00eaff;
            color: #101020;
            text-decoration: none;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
        }

        .btn:hover {
            background: #00bbcc;
        }

        .container {
            max-width: 900px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .top-bar h2 {
            color: #00eaff;
            margin: 0;
        }

        .my-rank-banner {
            background: #1b1b35;
            border-left: 4px solid #00eaff;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
            color: #e6faff;
        }

        .my-rank-banner span {
            color: #00eaff;
            font-weight: bold;
        }

        .filter-form {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        select {
            padding: 9px 14px;
            border-radius: 8px;
            border: 1px solid #00eaff;
            background: #1b1b35;
            color: white;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #1b1b35;
            border-radius: 10px;
            overflow: hidden;
        }

        th, td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #2b2b52;
        }

        th {
            background: #252548;
            color: #00eaff;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr.you-row {
            background: rgba(0, 234, 255, 0.12);
        }

        .you-badge {
            background: #00eaff;
            color: #101020;
            font-size: 11px;
            font-weight: bold;
            padding: 2px 7px;
            border-radius: 6px;
            margin-left: 6px;
        }

        .rank-1 {
            color: #ffd700;
            font-weight: bold;
        }

        .rank-2 {
            color: #d0d7de;
            font-weight: bold;
        }

        .rank-3 {
            color: #e09f68;
            font-weight: bold;
        }

        .empty-msg {
            background: #1b1b35;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            color: #cfd3ff;
        }
    </style>
</head>

<body>

<header>

    <h1>🏆 Leaderboard</h1>

    <div class="nav">

        <?php if ($isLoggedIn): ?>
            <span class="nav-user">
                Hi, <?php echo htmlspecialchars($username); ?>
            </span>
        <?php endif; ?>

        <a class="btn" href="index.php">Home</a>

        <a class="btn" href="games.php">All Games</a>

        <?php if ($isLoggedIn): ?>
            <a class="btn" href="logout.php">Logout</a>
        <?php else: ?>
            <a class="btn" href="login.php">Login</a>
        <?php endif; ?>

    </div>

</header>

<div class="container">

    <div class="top-bar">

        <h2>Top Player Scores</h2>

        <form class="filter-form"
              method="GET"
              action="leaderboard.php">

            <select name="game_id"
                    onchange="this.form.submit()">

                <option value="0">All Games</option>

                <?php foreach ($games as $game): ?>

                    <option
                        value="<?php echo (int)$game["id"]; ?>"
                        <?php
                        echo $selectedGameId === (int)$game["id"]
                            ? "selected"
                            : "";
                        ?>
                    >
                        <?php
                        echo htmlspecialchars($game["title"]);
                        ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </form>

    </div>

    <?php if ($isLoggedIn): ?>
        <div class="my-rank-banner">
            <?php if ($myRank !== null): ?>
                Your Current Rank: <span>#<?php echo (int)$myRank; ?></span>
            <?php else: ?>
                Your score has not been recorded in this view yet. Play a game and save your score!
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (count($scores) > 0): ?>

        <table>

            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Player</th>
                    <th>Game</th>
                    <th>Best Score</th>
                    <th>Updated</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($scores as $row): ?>

                    <?php
                    $rank = (int)$row["rank"];
                    $isYou = $isLoggedIn && ((int)$row["user_id"] === $currentUserId);
                    ?>

                    <tr class="<?php echo $isYou ? 'you-row' : ''; ?>">

                        <td class="<?php
                            echo $rank <= 3
                                ? 'rank-' . $rank
                                : '';
                        ?>">
                            #<?php echo $rank; ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($row["username"]);
                            ?>
                            <?php if ($isYou): ?>
                                <span class="you-badge">YOU</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($row["game_title"]);
                            ?>
                        </td>

                        <td>
                            <strong>
                                <?php echo (int)$row["best_score"]; ?>
                            </strong>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($row["last_played"]);
                            ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php else: ?>

        <div class="empty-msg">
            No score records found yet.
            Play games and save your score!
        </div>

    <?php endif; ?>

</div>

</body>
</html>