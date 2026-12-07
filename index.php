<?php
require_once "db.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$username = isset($_SESSION["username"]) ? $_SESSION["username"] : "";
$isAdmin = $isLoggedIn && isset($_SESSION["role"]) && $_SESSION["role"] === "admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Gaming Zone</title>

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
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        header h1 {
            color: #00eaff;
            margin: 0;
        }

        .nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .nav-user {
            color: #00eaff;
            font-weight: bold;
            margin-right: 5px;
        }

        .hero {
            text-align: center;
            padding: 50px 20px;
        }

        .hero h2 {
            font-size: 35px;
            color: #00eaff;
        }

        .games {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
            padding: 20px;
        }

        .game {
            background: #252545;
            padding: 25px;
            width: 250px;
            text-align: center;
            border-radius: 15px;
            box-shadow: 0 0 15px #000;
        }

        .game h2 {
            color: #00eaff;
        }

        .btn {
            display: inline-block;
            background: #00eaff;
            color: #101020;
            text-decoration: none;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn:hover {
            background: #00bbcc;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #aaa;
        }
    </style>
</head>

<body>


<header>
    <h1>🎮 My Gaming Zone</h1>

    <div class="nav">
        <a class="btn" href="games.php">All Games</a>

        <a class="btn" href="leaderboard.php">Leaderboard</a>

        <?php if ($isAdmin): ?>
            <a class="btn" href="admin.php">Admin Panel</a>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
            <span class="nav-user">
                Hi, <?php echo htmlspecialchars($username); ?>
            </span>
            <a class="btn" href="logout.php">Logout</a>
        <?php else: ?>
            <a class="btn" href="login.php">Login</a>
            <a class="btn" href="register.php">Register</a>
        <?php endif; ?>
    </div>
</header>
<section class="hero">
    <h2>Welcome to My Gaming Zone</h2>
    <p>Play Games | Have Fun | Make High Scores</p>
</section>

<section class="games">

    <div class="game">
        <h2>🐍 Snake Game</h2>
        <p>Eat food and grow your snake!</p>
        <a class="btn" href="snake_game.php">Play Now</a>
    </div>

    <div class="game">
        <h2>❌ Tic Tac Toe</h2>
        <p>Challenge your friends!</p>
        <a class="btn" href="tictactoe_game.php">Play Now</a>
    </div>

    <div class="game">
        <h2>🏎️ Car Racing</h2>
        <p>Drive fast and avoid obstacles!</p>
        <a class="btn" href="car_racing_game.php">Play Now</a>
    </div>

</section>

<footer>
    <p>© 2026 My Gaming Zone | MCA Minor Project</p>
</footer>

</body>
</html>