<?php

function getDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = getDatabaseConfig();

    $dsn = $config['dsn'] ?? getenv('QUOTE_DB_DSN');
    $username = $config['username'] ?? getenv('QUOTE_DB_USER');
    $password = $config['password'] ?? getenv('QUOTE_DB_PASSWORD');

    if (!$dsn || !$username || $password === false || $password === null) {
        throw new RuntimeException(
            'Database configuration is missing. Copy config.example.php to config.php '
            . 'and enter the database connection values.'
        );
    }

    $connection = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}

function getLegacyDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = getDatabaseConfig();
    $dsn = $config['legacy_dsn'] ?? getenv('LEGACY_DB_DSN');
    $username = $config['legacy_username'] ?? getenv('LEGACY_DB_USER');
    $password = $config['legacy_password'] ?? getenv('LEGACY_DB_PASSWORD');

    if (!$dsn || !$username || $password === false || $password === null) {
        throw new RuntimeException(
            'Legacy customer database configuration is missing. Add the legacy '
            . 'connection values to config.php.'
        );
    }

    $connection = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}

function getDatabaseConfig(): array
{
    static $config = null;

    if (is_array($config)) {
        return $config;
    }

    $config = [];
    $configPath = __DIR__ . '/config.php';

    if (is_file($configPath)) {
        $loadedConfig = require $configPath;

        if (is_array($loadedConfig)) {
            $config = $loadedConfig;
        }
    }

    return $config;
}
