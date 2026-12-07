<?php
require_once "db.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$username = $_SESSION["username"] ?? "";

// Fetch Snake Game ID from games table
$snakeGameId = 0;

$stmt = $conn->prepare("SELECT id FROM games WHERE title = ? LIMIT 1");
$gameTitle = "Snake Game";
$stmt->bind_param("s", $gameTitle);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $snakeGameId = (int)$row["id"];
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Snake Game - My Gaming Zone</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #101020;
            color: white;
            font-family: Arial, sans-serif;
            text-align: center;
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
            padding: 25px 15px;
        }

        h2 {
            color: #00eaff;
            margin: 10px 0 18px;
        }

        canvas {
            background: #182818;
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
            margin: 4px;
        }

        .btn:hover {
            background: #00bbcc;
        }

        .btn:disabled {
            background: #777;
            color: #ddd;
            cursor: not-allowed;
        }

        #saveStatus {
            color: #cfd3ff;
            min-height: 22px;
            margin-top: 12px;
        }
    </style>
</head>

<body>

<header>
    <h1>🐍 Snake Game</h1>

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

<div class="game-wrap">
    <h2>Score: <span id="score">0</span></h2>

    <canvas id="game" width="400" height="400"></canvas>

    <p class="controls-info">Use Arrow Keys to Move</p>

    <button class="btn" type="button" onclick="restartGame()">
        Restart Game
    </button>

    <button
        class="btn"
        id="saveScoreBtn"
        type="button"
        onclick="saveScore()"
        disabled
    >
        Save Score
    </button>

    <p id="saveStatus"></p>
</div>

<script>
    const canvas = document.getElementById("game");
    const ctx = canvas.getContext("2d");

    const box = 20;
    const cols = canvas.width / box;
    const rows = canvas.height / box;

    const snakeGameId = <?php echo (int)$snakeGameId; ?>;
    const isLoggedIn = <?php echo $isLoggedIn ? "true" : "false"; ?>;

    let snake;
    let food;
    let direction;
    let directionChanged;
    let score;
    let gameOver;
    let gameLoop;
    let scoreSaved;
    let isSaving;

    function restartGame() {
        snake = [
            { x: 200, y: 200 },
            { x: 180, y: 200 },
            { x: 160, y: 200 }
        ];

        direction = "RIGHT";
        directionChanged = false;
        score = 0;
        gameOver = false;
        scoreSaved = false;
        isSaving = false;

        document.getElementById("score").innerText = score;
        document.getElementById("saveScoreBtn").disabled = true;
        document.getElementById("saveStatus").innerText = "";

        createFood();

        clearInterval(gameLoop);
        gameLoop = setInterval(drawGame, 120);
    }

    function isOnSnake(x, y) {
        return snake.some(segment => segment.x === x && segment.y === y);
    }

    function createFood() {
        let newX;
        let newY;

        do {
            newX = Math.floor(Math.random() * cols) * box;
            newY = Math.floor(Math.random() * rows) * box;
        } while (isOnSnake(newX, newY));

        food = { x: newX, y: newY };
    }

    document.addEventListener("keydown", function(event) {
        if (["ArrowUp", "ArrowDown", "ArrowLeft", "ArrowRight"].includes(event.key)) {
            event.preventDefault();
        }

        if (gameOver || directionChanged) {
            return;
        }

        if (event.key === "ArrowUp" && direction !== "DOWN") {
            direction = "UP";
            directionChanged = true;
        } else if (event.key === "ArrowDown" && direction !== "UP") {
            direction = "DOWN";
            directionChanged = true;
        } else if (event.key === "ArrowLeft" && direction !== "RIGHT") {
            direction = "LEFT";
            directionChanged = true;
        } else if (event.key === "ArrowRight" && direction !== "LEFT") {
            direction = "RIGHT";
            directionChanged = true;
        }
    });

    function drawGame() {
        directionChanged = false;
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Draw food
        ctx.fillStyle = "red";
        ctx.fillRect(food.x, food.y, box, box);

        // Draw snake
        for (let i = 0; i < snake.length; i++) {
            ctx.fillStyle = i === 0 ? "#00eaff" : "#00aa66";
            ctx.fillRect(snake[i].x, snake[i].y, box, box);
        }

        let headX = snake[0].x;
        let headY = snake[0].y;

        if (direction === "UP") headY -= box;
        if (direction === "DOWN") headY += box;
        if (direction === "LEFT") headX -= box;
        if (direction === "RIGHT") headX += box;

        // Wall collision
        if (
            headX < 0 ||
            headY < 0 ||
            headX >= canvas.width ||
            headY >= canvas.height
        ) {
            endGame();
            return;
        }

        // Self collision
        for (let i = 0; i < snake.length; i++) {
            if (headX === snake[i].x && headY === snake[i].y) {
                endGame();
                return;
            }
        }

        let newHead = { x: headX, y: headY };

        // Eat food
        if (headX === food.x && headY === food.y) {
            score++;
            document.getElementById("score").innerText = score;
            createFood();
        } else {
            snake.pop();
        }

        snake.unshift(newHead);
    }

    function endGame() {
        clearInterval(gameLoop);
        gameOver = true;

        ctx.fillStyle = "white";
        ctx.font = "30px Arial";
        ctx.fillText("GAME OVER", 105, 200);

        document.getElementById("saveScoreBtn").disabled = false;
        document.getElementById("saveStatus").innerText =
            "Game over! Click Save Score to submit your score.";
    }

    async function saveScore() {
        const button = document.getElementById("saveScoreBtn");
        const status = document.getElementById("saveStatus");

        if (!gameOver || scoreSaved || isSaving) {
            return;
        }

        if (!isLoggedIn) {
            status.innerText = "Please log in first to save your score.";
            return;
        }

        if (snakeGameId <= 0) {
            status.innerText =
                "Snake Game was not found in the games table. Please check the game title.";
            return;
        }

        isSaving = true;
        button.disabled = true;
        status.innerText = "Saving score...";

        try {
            const response = await fetch("save_score.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: new URLSearchParams({
                    game_id: snakeGameId,
                    score: score
                })
            });

            const result = await response.json();

            if (response.ok && result.success) {
                scoreSaved = true;
                status.innerText = "Score " + score + " saved successfully!";
            } else {
                status.innerText = result.message || "Failed to save score.";
                button.disabled = false;
            }
        } catch (error) {
            console.error("Save score error:", error);
            status.innerText = "Connection error. Please try again.";
            button.disabled = false;
        } finally {
            isSaving = false;
        }
    }

    restartGame();
</script>

</body>
</html>