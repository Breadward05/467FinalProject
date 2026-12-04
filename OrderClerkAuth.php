<?php

require_once __DIR__ . '/Database.php';

function findOrderClerkUser(PDO $pdo, string $username): ?array
{
    $statement = $pdo->prepare(
        'SELECT username, password, role FROM users WHERE username = :username'
    );
    $statement->execute([':username' => $username]);
    $user = $statement->fetch();

    if (!$user || $user['role'] !== 'hq_order_clerk') {
        return null;
    }

    return $user;
}

function orderClerkPasswordIsValid(array $user, string $password): bool
{
    $storedPassword = (string) $user['password'];
    $passwordInfo = password_get_info($storedPassword);

    if (($passwordInfo['algoName'] ?? 'unknown') !== 'unknown') {
        return password_verify($password, $storedPassword);
    }

    // Compatibility with the team's current plaintext users table.
    return hash_equals($storedPassword, $password);
}

function requireOrderClerk(PDO $pdo): void
{
    $username = $_SESSION['username'] ?? '';

    if (!is_string($username) || $username === '') {
        header('Location: OrderClerkLogin.php');
        exit;
    }

    if (!findOrderClerkUser($pdo, $username)) {
        http_response_code(403);
        exit('Only an HQ order clerk can access purchase-order pages.');
    }
}
