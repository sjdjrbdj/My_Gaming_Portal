<?php
require_once "db.php";

header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$userId = (int)$_SESSION["user_id"];

$gameId = isset($_POST["game_id"])
    ? (int)$_POST["game_id"]
    : 0;

$score = isset($_POST["score"])
    ? (int)$_POST["score"]
    : -1;

if ($gameId <= 0 || $score < 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid game ID or score."
    ]);
    exit;
}

// Check whether game exists
$check = $conn->prepare(
    "SELECT id FROM games WHERE id = ?"
);

$check->bind_param("i", $gameId);
$check->execute();

$gameResult = $check->get_result();

if ($gameResult->num_rows === 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Game not found."
    ]);
    exit;
}

// Save score
$stmt = $conn->prepare(
    "INSERT INTO high_scores (user_id, game_id, score)
     VALUES (?, ?, ?)"
);

$stmt->bind_param("iii", $userId, $gameId, $score);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Score saved successfully!"
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Could not save score."
    ]);
}

$stmt->close();
$check->close();