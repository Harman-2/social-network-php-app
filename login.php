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
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $dbh = getDatabaseConnection();
                $stmt = $dbh->prepare("SELECT username, password, fullname FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($row) {
                    $storedPassword = $row['password'] ?? '';
                    $passwordMatches = false;

                    if ($storedPassword !== '' && (
                        password_verify($password, $storedPassword) ||
                        hash_equals($storedPassword, md5($password)) ||
                        hash_equals($storedPassword, $password)
                    )) {
                        $passwordMatches = true;
                    }

                    if ($passwordMatches) {
                        session_regenerate_id(true);
                        $_SESSION['username'] = $row['username'];
                        $_SESSION['fullname'] = $row['fullname'];
                        header('Location: social_network.php');
                        exit;
                    }
                }

                $error = 'Invalid username or password.';
            } catch (PDOException $e) {
                logError('Login failed', ['message' => $e->getMessage(), 'username' => $username]);
                $error = 'We could not complete your login right now. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login | Social Network</title>
</head>
<body>

<div class="login-container">
    <h2>Welcome to the Social Network</h2>
    <?php if ($error): ?>
        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['registered']) && $_GET['registered'] == '1'): ?>
        <div class="success-message">Account created successfully. Please log in.</div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
        <input type="text" name="username" placeholder="Username" maxlength="10" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>

    <p><a href="register.php">Create a new account</a></p>
</div>

</body>
</html>
