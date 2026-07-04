<?php
require_once 'config.php';

initializeApplication();
session_start();

if (isset($_SESSION['username'])) {
    header('Location: social_network.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($username === '' || $fullname === '' || $email === '' || $password === '' || $confirmPassword === '') {
            $error = 'Please fill in all fields.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,10}$/', $username)) {
            $error = 'Username must be 3-10 characters long and contain only letters, numbers, or underscores.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = 'Password must be at least 8 characters long and contain an uppercase letter and a number.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            try {
                $pdo = getDatabaseConnection();

                $checkStmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
                $checkStmt->execute([$username]);

                if ($checkStmt->fetch()) {
                    $error = 'That username already exists.';
                } else {
                    $insertStmt = $pdo->prepare('INSERT INTO users (username, fullname, email, password) VALUES (?, ?, ?, ?)');
                    $insertStmt->execute([$username, $fullname, $email, password_hash($password, PASSWORD_DEFAULT)]);

                    header('Location: login.php?registered=1');
                    exit;
                }
            } catch (PDOException $e) {
                logError('Registration failed', ['message' => $e->getMessage(), 'username' => $username]);
                $error = 'We could not create your account right now. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register | Social Network</title>
</head>
<body>

<script>
function checkPasswordStrength(password) {
    let score = 0;
    if (password.length >= 8) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[^A-Za-z0-9]/.test(password)) score++;

    const meter = document.getElementById('password-strength');
    const text = document.getElementById('password-strength-text');

    if (!meter || !text) return;

    meter.value = score;
    if (score <= 1) {
        text.textContent = 'Weak';
    } else if (score === 2) {
        text.textContent = 'Fair';
    } else if (score === 3) {
        text.textContent = 'Good';
    } else {
        text.textContent = 'Strong';
    }
}
</script>

<div class="register-container">
    <h2>Create an Account</h2>
    <?php if ($error): ?>
        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="register.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
        <input type="text" name="username" placeholder="Username" maxlength="10" required>
        <input type="text" name="fullname" placeholder="Full Name" maxlength="100" required>
        <input type="email" name="email" placeholder="Email" maxlength="100" required>
        <input type="password" name="password" placeholder="Password" required oninput="checkPasswordStrength(this.value)">
        <meter id="password-strength" min="0" max="4" value="0"></meter>
        <small id="password-strength-text">Password strength</small>
        <small>Use at least 8 characters, one uppercase letter, and one number.</small>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <button type="submit">Register</button>
    </form>

    <p><a href="login.php">Already have an account? Login</a></p>
</div>

</body>
</html>
