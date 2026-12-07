<?php
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$currentUserId = (int)$_SESSION["user_id"];
$isAdmin = isset($_SESSION["role"]) && $_SESSION["role"] === "admin";

if (!$isAdmin) {
    http_response_code(403);
    die("Access denied: Admin only.");
}

$message = "";
$error = "";

// 1. Add New User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_user"])) {
    $newUsername = trim($_POST["username"] ?? "");
    $newEmail = trim($_POST["email"] ?? "");
    $newPassword = $_POST["password"] ?? "";
    $newRole = ($_POST["role"] ?? "user") === "admin" ? "admin" : "user";

    if ($newUsername === "" || $newEmail === "" || $newPassword === "") {
        $error = "Username, email, and password are required.";
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO users (username, email, password, role, is_blocked) VALUES (?, ?, ?, ?, 0)"
        );
        $stmt->bind_param("ssss", $newUsername, $newEmail, $hashedPassword, $newRole);
        if ($stmt->execute()) {
            $message = "New user added successfully!";
        } else {
            $error = "Could not add user (username or email may already exist).";
        }
        $stmt->close();
    }
}

// 2. Toggle Block / Unblock
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_block"])) {
    $targetId = (int)($_POST["user_id"] ?? 0);
    $currentBlocked = (int)($_POST["current_blocked"] ?? 0);

    if ($targetId === $currentUserId) {
        $error = "You cannot block your own account.";
    } elseif ($targetId > 0) {
        $nextBlocked = $currentBlocked === 1 ? 0 : 1;
        $stmt = $conn->prepare("UPDATE users SET is_blocked = ? WHERE user_id = ?");
        $stmt->bind_param("ii", $nextBlocked, $targetId);
        if ($stmt->execute()) {
            $message = $nextBlocked === 1 ? "User has been blocked." : "User has been unblocked.";
        } else {
            $error = "Could not update user status.";
        }
        $stmt->close();
    }
}

// 3. Delete User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_user"])) {
    $targetId = (int)($_POST["user_id"] ?? 0);

    if ($targetId === $currentUserId) {
        $error = "You cannot delete your own admin account.";
    } elseif ($targetId > 0) {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $targetId);
        if ($stmt->execute()) {
            $message = "User has been deleted.";
        } else {
            $error = "Could not delete user.";
        }
        $stmt->close();
    }
}

// Fetch all users
$users = [];
$res = $conn->query("SELECT user_id, username, email, role, is_blocked FROM users ORDER BY user_id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $users[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - My Gaming Zone</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #101020; color: #fff; font-family: Arial, sans-serif; }
        header { background: #1b1b35; padding: 16px 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        header h1 { margin: 0; color: #00eaff; font-size: 22px; }
        .btn { display: inline-block; padding: 8px 14px; background: #00eaff; color: #101020; text-decoration: none; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 13px; }
        .btn-danger { background: #ff4d6d; color: #fff; }
        .btn-warn { background: #ffb703; color: #101020; }
        .container { max-width: 960px; margin: 30px auto; padding: 0 20px; }
        .card { background: #1b1b35; padding: 20px; border-radius: 10px; margin-bottom: 24px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 10px; }
        input, select { padding: 9px 12px; border-radius: 6px; border: 1px solid #2b2b52; background: #101020; color: #fff; }
        table { width: 100%; border-collapse: collapse; background: #1b1b35; border-radius: 10px; overflow: hidden; }
        th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid #2b2b52; }
        th { background: #252548; color: #00eaff; }
        .msg { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; background: #143d33; color: #00ff99; }
        .err { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; background: #4a1525; color: #ff8fa3; }
    </style>
</head>
<body>
<header>
    <h1>🛡️ Admin Panel</h1>
    <div>
        <a class="btn" href="index.php">Home</a>
        <a class="btn" href="leaderboard.php">Leaderboard</a>
        <a class="btn" href="logout.php">Logout</a>
    </div>
</header>

<div class="container">
    <?php if ($message !== ""): ?><div class="msg"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error !== ""): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card">
        <h2 style="margin-top:0;color:#00eaff;">Add New User</h2>
        <form method="POST" class="form-row">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="role">
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>
            <button type="submit" name="add_user" class="btn">Add User</button>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <?php $blocked = (int)($u["is_blocked"] ?? 0) === 1; ?>
                <tr>
                    <td><?php echo (int)$u["user_id"]; ?></td>
                    <td><?php echo htmlspecialchars($u["username"]); ?></td>
                    <td><?php echo htmlspecialchars($u["email"]); ?></td>
                    <td><?php echo htmlspecialchars($u["role"] ?? "user"); ?></td>
                    <td><?php echo $blocked ? "Blocked" : "Active"; ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?php echo (int)$u["user_id"]; ?>">
                            <input type="hidden" name="current_blocked" value="<?php echo $blocked ? 1 : 0; ?>">
                            <button type="submit" name="toggle_block" class="btn btn-warn">
                                <?php echo $blocked ? "Unblock" : "Block"; ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                            <input type="hidden" name="user_id" value="<?php echo (int)$u["user_id"]; ?>">
                            <button type="submit" name="delete_user" class="btn btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>