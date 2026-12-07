?php
session_start();
include 'db.php';

$errorMsg = "";
$successMsg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $errorMsg = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $errorMsg = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirmPassword) {
        $errorMsg = "Password and Confirm Password do not match.";
    } else {
        $checkSql = "SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ss", $username, $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult && $checkResult->num_rows > 0) {
            $errorMsg = "This username or email is already registered.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insertSql = "INSERT INTO users (username, email, password, status) VALUES (?, ?, ?, 'active')";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("sss", $username, $email, $hashedPassword);

            if ($insertStmt->execute()) {
                $successMsg = "Registration successful! You can now log in.";
                $_POST = [];
            } else {
                $errorMsg = "Something went wrong during registration. Please try again.";
            }
            $insertStmt->close();
        }
        $checkStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - My Gaming Zone</title>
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

        .signup-card {
            width: 100%;
            max-width: 440px;
            background: #252545;
            padding: 28px;
            border-radius: 15px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.65);
        }

        .signup-card h2 {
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

        .alert-success {
            background: #133b2e;
            border: 1px solid #00e676;
            color: #9effc8;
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
    </div>
</header>

<div class="main-wrap">
    <div class="signup-card">
        <h2>Create Account</h2>

        <div id="jsErrorBox" class="alert-error" style="<?php echo $errorMsg !== '' ? 'display: block;' : 'display: none;'; ?>">
            <?php echo htmlspecialchars($errorMsg); ?>
        </div>

        <?php if ($successMsg !== ''): ?>
            <div class="alert-success">
                <?php echo htmlspecialchars($successMsg); ?>
            </div>
        <?php endif; ?>

        <form id="signupForm" action="register.php" method="POST" novalidate>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Choose a username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Create a password (min 6 chars)" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" required>
            </div>
            <button type="submit" class="btn submit-btn">Sign Up</button>
            <div class="helper-text">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </form>
    </div>
</div>

<footer>
    <p>© 2026 My Gaming Zone | MCA Minor Project</p>
</footer>

<script>
    const signupForm = document.getElementById("signupForm");
    const jsErrorBox = document.getElementById("jsErrorBox");

    function showError(msg) {
        jsErrorBox.textContent = msg;
        jsErrorBox.style.display = "block";
    }

    signupForm.addEventListener("submit", function (e) {
        const usernameVal = document.getElementById("username").value.trim();
        const emailVal = document.getElementById("email").value.trim();
        const passVal = document.getElementById("password").value;
        const confirmVal = document.getElementById("confirm_password").value;

        if (!usernameVal || !emailVal || !passVal || !confirmVal) {
            e.preventDefault();
            showError("All fields are required.");
            return;
        }

        if (passVal.length < 6) {
            e.preventDefault();
            showError("Password must be at least 6 characters long.");
            return;
        }

        if (passVal !== confirmVal) {
            e.preventDefault();
            showError("Password and Confirm Password do not match.");
        }
    });
</script>

</body>
</html>