<?php

session_start();

require_once __DIR__ . '/OrderClerkAuth.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$loginError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (!is_string($submittedToken)
            || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
            throw new RuntimeException('The form expired. Refresh the page and try again.');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $pdo = getDatabaseConnection();
        $user = findOrderClerkUser($pdo, $username);

        if (!$user || !orderClerkPasswordIsValid($user, $password)) {
            throw new RuntimeException('Invalid HQ order clerk username or password.');
        }

        session_regenerate_id(true);
        $_SESSION['username'] = $user['username'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        header('Location: ConvertQuote.php');
        exit;
    } catch (Throwable $error) {
        if ($error instanceof PDOException) {
            error_log('Order clerk login database error: ' . $error->getMessage());
            $loginError = 'Login is unavailable. Check the database configuration.';
        } else {
            $loginError = $error->getMessage();
        }
    }
}

function escapeOrderClerkLoginHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HQ Order Clerk Login</title>
</head>
<body>
    <h1>HQ Order Clerk Login</h1>

    <?php if ($loginError !== ''): ?>
        <p><?= escapeOrderClerkLoginHtml($loginError) ?></p>
    <?php endif; ?>

    <form method="post" action="OrderClerkLogin.php">
        <input type="hidden" name="csrf_token"
            value="<?= escapeOrderClerkLoginHtml($_SESSION['csrf_token']) ?>">
        <label>
            Username
            <input type="text" name="username" required autocomplete="username">
        </label>
        <br>
        <label>
            Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <br>
        <button type="submit">Sign in</button>
    </form>
</body>
</html>
