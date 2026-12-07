<?php
require_once 'db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = $isLoggedIn && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$errorMsg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $loginInput = trim($_POST['email'] ?? $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($loginInput === '' || $password === '') {
        $errorMsg = "Both email/username and password are required.";
    } else {
        $sql = "SELECT user_id, username, email, password, status, role, is_blocked 
                FROM users 
                WHERE email = ? OR username = ? 
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ss", $loginInput, $loginInput);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();
        } else {
            $user = null;
        }

        if ($user && password_verify($password, $user['password'])) {
            $isBlocked = ((int)($user['is_blocked'] ?? 0) === 1) || (($user['status'] ?? 'active') === 'blocked');
            if ($isBlocked) {
                $errorMsg = "Your account has been blocked by the admin.";
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'] ?? 'user';

                header("Location: index.php");
                exit;
            }
        } else {
            $errorMsg = "Invalid credentials!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - My Gaming Zone</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #101020;
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: #1b1b35;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        header h1 {
            color: #00eaff;
            margin: 0;
            font-size: 24px;
        }

        .nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            background: #00eaff;
            color: #101020;
            text-decoration: none;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }

        .btn:hover {
            background: #00bbcc;
        }

        .main-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: #252545;
            padding: 28px;
            border-radius: 15px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.65);
        }

        .login-card h2 {
            color: #00eaff;
            margin: 0 0 18px;
        }

        .alert-error {
            background: #421722;
            border: 1px solid #ff5252;
            color: #ffb3b3;
            padding: 11px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
            font-weight: bold;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            color: #cfd3ff;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #3c3c6e;
            background: #14142b;
            color: #ffffff;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #00eaff;
        }

        .submit-btn {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
            font-size: 15px;
        }

        .helper-text {
            margin-top: 14px;
            text-align: center;
            font-size: 13px;
            color: #b8bce6;
        }

        .helper-text a {
            color: #00eaff;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #aaa;
            font-size: 13px;
        }
    </style>
</head>
<body>

<header>
    <h1>🎮 My Gaming Zone</h1>
    <div class="nav">
        <a class="btn" href="index.php">Home</a>
        <a class="btn" href="games.php">All Games</a>
        <?php if ($isAdmin): ?>
            <a class="btn" href="admin.php">Admin Panel</a>
        <?php endif; ?>
    </div>
</header>

<div class="main-wrap">
    <div class="login-card">
        <h2>Login</h2>

        <div id="jsErrorBox" class="alert-error" style="<?php echo $errorMsg !== '' ? 'display: block;' : 'display: none;'; ?>">
            <?php echo htmlspecialchars($errorMsg); ?>
        </div>

        <form id="loginForm" action="login.php" method="POST" novalidate>
            <div class="form-group">
                <label for="email">Username or Email</label>
                <input type="text" id="email" name="email" placeholder="Enter username or email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn submit-btn">Login</button>
            <div class="helper-text">
                New user? <a href="register.php">Register here</a>
            </div>
        </form>
    </div>
</div>

<footer>
    <p>© 2026 My Gaming Zone | MCA Minor Project</p>
</footer>

<script>
    const loginForm = document.getElementById("loginForm");
    const jsErrorBox = document.getElementById("jsErrorBox");

    function showError(msg) {
        jsErrorBox.textContent = msg;
        jsErrorBox.style.display = "block";
    }

    loginForm.addEventListener("submit", function (e) {
        const emailVal = document.getElementById("email").value.trim();
        const passVal = document.getElementById("password").value;

        if (!emailVal || !passVal) {
            e.preventDefault();
            showError("Both email/username and password are required.");
        }
    });
</script>

</body>
</html>