<?php
require_once "db.php";

$gameFiles = [
    "Snake Game"  => "snake_game.php",
    "Tic Tac Toe" => "tictactoe_game.php",
    "Car Racing"  => "car_racing_game.php",
];

$games = [];
$sql = "SELECT id, title, description, available_slots, page_file FROM games ORDER BY id ASC";
$result = mysqli_query($conn, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $title = $row["title"];
        $dbPage = trim((string) ($row["page_file"] ?? ""));

        if ($dbPage !== "") {
            $row["page_file"] = $dbPage;
        } elseif (isset($gameFiles[$title])) {
            $row["page_file"] = $gameFiles[$title];
        } else {
            $row["page_file"] = "index.php";
        }

        $row["available_slots"] = (int) ($row["available_slots"] ?? 0);
        $games[] = $row;
    }
    mysqli_free_result($result);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Games - My Gaming Zone</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #101020;
            color: white;
        }

        header {
            background: #1b1b35;
            padding: 20px;
            text-align: center;
        }

        h1 {
            color: #00eaff;
            margin: 0 0 10px 0;
        }

        .top-links {
            margin-top: 10px;
        }

        .games {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
            padding: 30px;
        }

        .game {
            background: #252545;
            padding: 25px;
            width: 240px;
            text-align: center;
            border-radius: 15px;
            box-shadow: 0 0 15px #000;
        }

        .game h2 {
            color: #00eaff;
            margin-top: 0;
        }

        .slots {
            color: #9be7ff;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .btn {
            display: inline-block;
            background: #00eaff;
            color: #101020;
            text-decoration: none;
            border: none;
            padding: 12px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            margin: 4px;
        }

        .btn:hover {
            background: #00bbcc;
        }

        .btn-disabled {
            background: #44476a;
            color: #b5b8d8;
            cursor: not-allowed;
        }

        .btn-disabled:hover {
            background: #44476a;
        }
    </style>
</head>

<body>

    <header>
        <h1>🎮 My Gaming Zone</h1>
        <p>Welcome to the world of games!</p>
        <div class="top-links">
            <a class="btn" href="index.php">Home</a>
            <?php if (isset($_SESSION["user_id"])): ?>
                <a class="btn" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="btn" href="login.php">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="games">
        <?php if (!empty($games)): ?>
            <?php foreach ($games as $game): ?>
                <div class="game">
                    <h2><?php echo htmlspecialchars($game["title"]); ?></h2>
                    <p><?php echo htmlspecialchars($game["description"]); ?></p>
                    <div class="slots">Available Slots: <?php echo (int) $game["available_slots"]; ?></div>

                    <?php if ($game["available_slots"] > 0): ?>
                        <a class="btn" href="<?php echo htmlspecialchars($game["page_file"]); ?>">Play Now</a>
                    <?php else: ?>
                        <span class="btn btn-disabled">No Slots Left</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No games are currently available in the database.</p>
        <?php endif; ?>
    </div>

</body>
</html>