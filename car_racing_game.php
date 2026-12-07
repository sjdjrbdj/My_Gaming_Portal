<?php
require_once "db.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$username = $_SESSION["username"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Racing - My Gaming Zone</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #101020;
            color: white;
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 0;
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

        .game-wrap {
            padding: 25px 20px;
        }

        .scoreboard {
            color: #00eaff;
            margin: 10px 0 18px;
            font-size: 20px;
        }

        canvas {
            background: #1b1b35;
            border: 4px solid #00eaff;
            border-radius: 8px;
            max-width: 95%;
            display: block;
            margin: 0 auto;
        }

        .controls-info {
            color: #cfd3ff;
            margin: 14px 0;
        }

        .status-text {
            color: #9beeff;
            font-size: 14px;
            min-height: 20px;
            margin: 6px 0 10px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #00eaff;
            color: #101020;
            text-decoration: none;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
            margin-top: 8px;
        }

        .btn:hover {
            background: #00bbcc;
        }
    </style>
</head>

<body>

    <header>
        <h1>🏎️ Car Racing</h1>
        <div class="nav">
            <?php if ($isLoggedIn): ?>
                <span class="nav-user">Hi, <?php echo htmlspecialchars($username); ?></span>
            <?php endif; ?>
            <a class="btn" href="index.php">Home</a>
            <a class="btn" href="games.php">All Games</a>
            <a class="btn" href="leaderboard.php">Leaderboard</a>
            <?php if ($isLoggedIn): ?>
                <a class="btn" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="btn" href="login.php">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="game-wrap">
        <div class="scoreboard">
            Score: <span id="score">0</span> | Best: <span id="bestScore">0</span>
        </div>

        <canvas id="game" width="300" height="450"></canvas>

        <p class="controls-info">Use Left / Right Arrow Keys to Move</p>
        <div id="saveStatus" class="status-text"></div>

        <button class="btn" type="button" onclick="restartGame()">Restart Game</button>
    </div>

    <script>
        // Check the actual Car Racing ID in phpMyAdmin -> games table and set it here
        const CAR_RACING_GAME_ID = 3;

        const canvas = document.getElementById("game");
        const ctx = canvas.getContext("2d");

        const roadWidth = canvas.width;
        const roadHeight = canvas.height;

        const carWidth = 40;
        const carHeight = 70;

        let carX;
        let carY;
        let enemyX;
        let enemyY;
        let enemySpeed;
        let lineOffset;
        let score;
        let bestScore = Number(localStorage.getItem("carRacingBestScore") || 0);
        let gameOver;
        let gameLoop;

        document.getElementById("bestScore").innerText = bestScore;

        function sendScoreToLeaderboard(finalScore) {
            const statusEl = document.getElementById("saveStatus");
            statusEl.innerText = "Saving score to leaderboard...";

            const body = new URLSearchParams();
            body.append("game_id", CAR_RACING_GAME_ID);
            body.append("score", finalScore);

            fetch("save_score.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: body.toString()
            })
            .then(async (res) => {
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    statusEl.innerText = "Score saved to leaderboard!";
                } else {
                    statusEl.innerText = data.message || "Score not saved.";
                }
            })
            .catch(() => {
                statusEl.innerText = "Could not connect to server to save score.";
            });
        }

        function restartGame() {
            carX = roadWidth / 2 - carWidth / 2;
            carY = roadHeight - carHeight - 20;

            spawnEnemy();

            enemySpeed = 5;
            lineOffset = 0;
            score = 0;
            gameOver = false;

            document.getElementById("score").innerText = score;
            document.getElementById("bestScore").innerText = bestScore;
            document.getElementById("saveStatus").innerText = "";

            clearInterval(gameLoop);
            gameLoop = setInterval(drawGame, 30);
        }

        function spawnEnemy() {
            const lanes = [35, 130, 225];
            enemyX = lanes[Math.floor(Math.random() * lanes.length)];
            enemyY = -carHeight;
        }

        document.addEventListener("keydown", function(event) {
            if (event.key === "ArrowLeft" || event.key === "ArrowRight") {
                event.preventDefault();
            }

            if (gameOver) return;

            if (event.key === "ArrowLeft" && carX > 15) {
                carX -= 25;
            }

            if (event.key === "ArrowRight" && carX < roadWidth - carWidth - 15) {
                carX += 25;
            }
        });

        function drawRoad() {
            ctx.fillStyle = "#252545";
            ctx.fillRect(0, 0, roadWidth, roadHeight);

            // Road side borders
            ctx.fillStyle = "#00eaff";
            ctx.fillRect(5, 0, 5, roadHeight);
            ctx.fillRect(roadWidth - 10, 0, 5, roadHeight);

            // Moving lane dividers
            ctx.fillStyle = "#aaa";
            for (let y = -40 + lineOffset; y < roadHeight; y += 60) {
                ctx.fillRect(100, y, 5, 30);
                ctx.fillRect(195, y, 5, 30);
            }

            lineOffset += enemySpeed;
            if (lineOffset >= 60) {
                lineOffset = 0;
            }
        }

        function drawGame() {
            if (gameOver) return;

            drawRoad();

            // Player car
            ctx.fillStyle = "#00eaff";
            ctx.fillRect(carX, carY, carWidth, carHeight);

            // Enemy car
            ctx.fillStyle = "#ff4d6d";
            ctx.fillRect(enemyX, enemyY, carWidth, carHeight);

            enemyY += enemySpeed;

            // Check collision
            if (
                carX < enemyX + carWidth &&
                carX + carWidth > enemyX &&
                carY < enemyY + carHeight &&
                carY + carHeight > enemyY
            ) {
                endGame();
                return;
            }

            // Enemy passed player car
            if (enemyY > roadHeight) {
                score++;
                document.getElementById("score").innerText = score;

                if (score > bestScore) {
                    bestScore = score;
                    localStorage.setItem("carRacingBestScore", bestScore);
                    document.getElementById("bestScore").innerText = bestScore;
                }

                if (score % 5 === 0) {
                    enemySpeed += 1;
                }

                spawnEnemy();
            }
        }

        function endGame() {
            if (gameOver) return;
            gameOver = true;
            clearInterval(gameLoop);

            ctx.fillStyle = "rgba(16, 16, 32, 0.75)";
            ctx.fillRect(0, 0, roadWidth, roadHeight);

            ctx.fillStyle = "white";
            ctx.font = "28px Arial";
            ctx.fillText("GAME OVER", 68, 215);

            ctx.fillStyle = "#00eaff";
            ctx.font = "18px Arial";
            ctx.fillText("Final Score: " + score, 86, 250);

            sendScoreToLeaderboard(score);
        }

        restartGame();
    </script>

</body>
</html>