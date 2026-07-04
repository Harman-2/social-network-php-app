<?php
require_once 'config.php';

initializeApplication();
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$currentUser = $_SESSION['username'];

try {
    $db = getDatabaseConnection();

    if (isset($_POST['signout'])) {
        $token = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            throw new RuntimeException('Invalid security token.');
        }
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit;
    }

    if (isset($_GET['add'])) {
        $token = $_GET['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            throw new RuntimeException('Invalid security token.');
        }
        $personToAdd = substr($_GET['add'], 0, 10);

        if ($personToAdd !== $currentUser) {
            $addQuery = $db->prepare("INSERT IGNORE INTO friends (user, friend) VALUES (?, ?)");
            $addQuery->execute([$currentUser, $personToAdd]);
        }

        header("Location: social_network.php");
        exit;
    }

    if (isset($_GET['delete'])) {
        $token = $_GET['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            throw new RuntimeException('Invalid security token.');
        }
        $personToRemove = substr($_GET['delete'], 0, 10);

        $removeQuery = $db->prepare("DELETE FROM friends WHERE user = ? AND friend = ?");
        $removeQuery->execute([$currentUser, $personToRemove]);

        header("Location: social_network.php");
        exit;
    }

    
    $profileQuery = $db->prepare("SELECT username, fullname, email FROM users WHERE username = ?");
    $profileQuery->execute([$currentUser]);
    $profile = $profileQuery->fetch(PDO::FETCH_ASSOC);

    
    $friendsQuery = $db->prepare("
        SELECT u.username, u.fullname, u.email
        FROM users u
        INNER JOIN friends f ON u.username = f.friend
        WHERE f.user = ?
        ORDER BY u.username
    ");
    $friendsQuery->execute([$currentUser]);
    $friendList = $friendsQuery->fetchAll(PDO::FETCH_ASSOC);

    
    $othersQuery = $db->prepare("
        SELECT username, fullname, email
        FROM users
        WHERE username != ?
        AND username NOT IN (SELECT friend FROM friends WHERE user = ?)
        ORDER BY username
    ");
    $othersQuery->execute([$currentUser, $currentUser]);
    $availableUsers = $othersQuery->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {
    logError('Dashboard load failed', ['message' => $error->getMessage(), 'user' => $currentUser]);
    die("We could not load your dashboard right now. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Social Network - <?php echo htmlspecialchars($currentUser); ?></title>
</head>
<body>

<h2>Hello, <?php echo htmlspecialchars($profile['fullname']); ?></h2>

<form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
    <button type="submit" name="signout">Logout</button>
</form>

<hr>

<h3>Your Profile</h3>
<p><strong>Username:</strong> <?php echo htmlspecialchars($profile['username']); ?></p>
<p><strong>Email:</strong> <?php echo htmlspecialchars($profile['email']); ?></p>

<hr>

<h3>Your Friends</h3>
<?php if (empty($friendList)): ?>
    <p>You do not have any friends added.</p>
<?php else: ?>
    <table border="1" cellpadding="6">
        <tr><th>Username</th><th>Name</th><th>Email</th><th></th></tr>
        <?php foreach ($friendList as $friend): ?>
        <tr>
            <td><?php echo htmlspecialchars($friend['username']); ?></td>
            <td><?php echo htmlspecialchars($friend['fullname']); ?></td>
            <td><?php echo htmlspecialchars($friend['email']); ?></td>
            <td><a href="social_network.php?delete=<?php echo urlencode($friend['username']); ?>&csrf_token=<?php echo urlencode(generateCsrfToken()); ?>">Remove</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<hr>

<h3>People You May Know</h3>
<?php if (empty($availableUsers)): ?>
    <p>No new users to add.</p>
<?php else: ?>
    <table border="1" cellpadding="6">
        <tr><th>Username</th><th>Name</th><th>Email</th><th></th></tr>
        <?php foreach ($availableUsers as $user): ?>
        <tr>
            <td><?php echo htmlspecialchars($user['username']); ?></td>
            <td><?php echo htmlspecialchars($user['fullname']); ?></td>
            <td><?php echo htmlspecialchars($user['email']); ?></td>
            <td><a href="social_network.php?add=<?php echo urlencode($user['username']); ?>&csrf_token=<?php echo urlencode(generateCsrfToken()); ?>">Add</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</body>
</html>
