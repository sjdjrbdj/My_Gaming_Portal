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
    <title>Tic Tac Toe - My Gaming Zone</title>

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

        .stats-bar {
            display: inline-flex;
            gap: 16px;
            flex-wrap: wrap;
            justify-content: center;
            background: #1b1b35;
            border: 1px solid #2b2b52;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 15px;
            color: #e6faff;
            margin-bottom: 10px;
        }

        .stats-bar span strong {
            color: #00eaff;
        }

        #status {
            color: #00eaff;
            margin: 15px 0;
        }

        .board {
            display: grid;
            grid-template-columns: repeat(3, 90px);
            gap: 10px;
            justify-content: center;
            margin: 25px auto;
        }

        .cell {
            width: 90px;
            height: 90px;
            background: #252545;
            border: 2px solid #00eaff;
            border-radius: 12px;
            font-size: 36px;
            font-weight: bold;
            color: #00eaff;
            cursor: pointer;
        }

        .cell:hover {
            background: #1b1b35;
        }

        .cell.win-cell {
            background: #143d33;
            border-color: #00ff99;
        }

        .status-text {
            color: #9beeff;
            font-size: 14px;
            min-height: 20px;
            margin: 8px 0 12px;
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
            margin: 5px;
        }

        .btn:hover {
            background: #00bbcc;
        }
    </style>
</head>

<body>

    <header>
        <h1>❌ Tic Tac Toe</h1>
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
        <div class="stats-bar">
            <span>Wins: <strong id="winsCount">0</strong></span>
            <span>Draws: <strong id="drawsCount">0</strong></span>
            <span>Losses: <strong id="lossesCount">0</strong></span>
            <span>Win Points: <strong id="winPointsCount">0</strong></span>
        </div>

        <h2 id="status">Player X's Turn</h2>

        <div class="board">
            <button class="cell" type="button" onclick="makeMove(0)"></button>
            <button class="cell" type="button" onclick="makeMove(1)"></button>
            <button class="cell" type="button" onclick="makeMove(2)"></button>
            <button class="cell" type="button" onclick="makeMove(3)"></button>
            <button class="cell" type="button" onclick="makeMove(4)"></button>
            <button class="cell" type="button" onclick="makeMove(5)"></button>
            <button class="cell" type="button" onclick="makeMove(6)"></button>
            <button class="cell" type="button" onclick="makeMove(7)"></button>
            <button class="cell" type="button" onclick="makeMove(8)"></button>
        </div>

        <div id="saveStatus" class="status-text"></div>

        <button class="btn" type="button" onclick="restartGame()">Restart Game</button>
    </div>

    <script>
        // Check the actual Tic Tac Toe ID in phpMyAdmin -> games table and set it here
        const TIC_TAC_TOE_GAME_ID = 2;

        const WIN_POINTS = 10;
        const DRAW_POINTS = 2;
        const LOSS_POINTS = 0;

        let board;
        let currentPlayer;
        let gameOver;
        let scoreSubmitted;

        let wins = Number(localStorage.getItem("tttWins") || 0);
        let draws = Number(localStorage.getItem("tttDraws") || 0);
        let losses = Number(localStorage.getItem("tttLosses") || 0);

        const winPatterns = [
            [0, 1, 2],
            [3, 4, 5],
            [6, 7, 8],
            [0, 3, 6],
            [1, 4, 7],
            [2, 5, 8],
            [0, 4, 8],
            [2, 4, 6]
        ];

        function calculateWinPoints() {
            return (wins * WIN_POINTS) + (draws * DRAW_POINTS) + (losses * LOSS_POINTS);
        }

        function updateStatsUI() {
            document.getElementById("winsCount").innerText = wins;
            document.getElementById("drawsCount").innerText = draws;
            document.getElementById("lossesCount").innerText = losses;
            document.getElementById("winPointsCount").innerText = calculateWinPoints();

            localStorage.setItem("tttWins", wins);
            localStorage.setItem("tttDraws", draws);
            localStorage.setItem("tttLosses", losses);
        }

        function sendScoreToLeaderboard(pointsToSave) {
            const statusEl = document.getElementById("saveStatus");
            statusEl.innerText = "Saving match points to leaderboard...";

            const body = new URLSearchParams();
            body.append("game_id", TIC_TAC_TOE_GAME_ID);
            body.append("score", pointsToSave);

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
                    statusEl.innerText = "Leaderboard updated (+" + pointsToSave + " Win Points)!";
                } else {
                    statusEl.innerText = data.message || "Could not update leaderboard.";
                }
            })
            .catch(() => {
                statusEl.innerText = "Network error while saving score.";
            });
        }

        function recordMatchResult(outcome) {
            if (scoreSubmitted) return;
            scoreSubmitted = true;

            let matchPoints = LOSS_POINTS;

            if (outcome === "win") {
                wins += 1;
                matchPoints = WIN_POINTS;
            } else if (outcome === "draw") {
                draws += 1;
                matchPoints = DRAW_POINTS;
            } else if (outcome === "loss") {
                losses += 1;
                matchPoints = LOSS_POINTS;
            }

            updateStatsUI();
            sendScoreToLeaderboard(matchPoints);
        }

        function restartGame() {
            board = ["", "", "", "", "", "", "", "", ""];
            currentPlayer = "X";
            gameOver = false;
            scoreSubmitted = false;

            document.getElementById("status").innerText = "Player X's Turn";
            document.getElementById("saveStatus").innerText = "";

            const cells = document.getElementsByClassName("cell");
            for (let i = 0; i < cells.length; i++) {
                cells[i].innerText = "";
                cells[i].style.color = "#00eaff";
                cells[i].classList.remove("win-cell");
            }
        }

        function makeMove(index) {
            if (gameOver || board[index] !== "") {
                return;
            }

            board[index] = currentPlayer;

            const cells = document.getElementsByClassName("cell");
            cells[index].innerText = currentPlayer;
            cells[index].style.color = currentPlayer === "X" ? "#00eaff" : "#00ff99";

            const winningLine = checkWin();
            if (winningLine) {
                winningLine.forEach(idx => cells[idx].classList.add("win-cell"));
                document.getElementById("status").innerText = "Player " + currentPlayer + " Wins!";
                gameOver = true;

                // Treat Player X as the primary player when calculating win/loss
                if (currentPlayer === "X") {
                    recordMatchResult("win");
                } else {
                    recordMatchResult("loss");
                }
                return;
            }

            if (checkDraw()) {
                document.getElementById("status").innerText = "Game Draw!";
                gameOver = true;
                recordMatchResult("draw");
                return;
            }

            currentPlayer = currentPlayer === "X" ? "O" : "X";
            document.getElementById("status").innerText = "Player " + currentPlayer + "'s Turn";
        }

        function checkWin() {
            for (let i = 0; i < winPatterns.length; i++) {
                const [a, b, c] = winPatterns[i];
                if (
                    board[a] !== "" &&
                    board[a] === board[b] &&
                    board[a] === board[c]
                ) {
                    return [a, b, c];
                }
            }
            return null;
        }

        function checkDraw() {
            for (let i = 0; i < board.length; i++) {
                if (board[i] === "") {
                    return false;
                }
            }
            return true;
        }

        updateStatsUI();
        restartGame();
    </script>

</body>
</html>