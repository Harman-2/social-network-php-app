<?php

function loadEnvFile(): void
{
    $envFile = __DIR__ . '/.env';
    if (!is_file($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) {
            continue;
        }

        [$name, $value] = array_pad(explode('=', $line, 2), 2, '');
        $name = trim($name);
        $value = trim($value);

        if ($name === '' || getenv($name) !== false) {
            continue;
        }

        putenv("{$name}={$value}");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

function initializeApplication(): void
{
    loadEnvFile();

    if (!headers_sent()) {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        ini_set('error_log', __DIR__ . '/storage/logs/php-errors.log');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header('X-Frame-Options: DENY');
    }

    $isProduction = (getenv('APP_ENV') ?: 'local') === 'production';
    if ($isProduction && empty($_SERVER['HTTPS']) && empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        if (!headers_sent()) {
            $redirectUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $_SERVER['REQUEST_URI'];
            header('Location: ' . $redirectUrl, true, 301);
            exit;
        }
    }

    $secureCookie = filter_var(getenv('SESSION_COOKIE_SECURE') ?: ($isProduction ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);
    $sameSite = getenv('SESSION_COOKIE_SAMESITE') ?: 'Lax';

    session_name('social_network_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => $sameSite,
    ]);
}

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function getDatabaseConfig(): array
{
    return [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'SocialNetwork',
        'user' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
        'socket' => getenv('DB_SOCKET') ?: '',
    ];
}

function logError(string $message, array $context = []): void
{
    $logFile = __DIR__ . '/storage/logs/app.log';
    $dir = dirname($logFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $timestamp = date('Y-m-d H:i:s');
    $contextText = $context ? ' ' . json_encode($context) : '';
    file_put_contents($logFile, "[$timestamp] $message$contextText" . PHP_EOL, FILE_APPEND);
}

function getDatabaseConnection(): PDO
{
    $config = getDatabaseConfig();

    $socketPath = $config['socket'];
    $dsn = '';

    if ($socketPath !== '' && file_exists($socketPath)) {
        $dsn = sprintf(
            'mysql:unix_socket=%s;dbname=%s;charset=%s',
            $socketPath,
            $config['name'],
            $config['charset']
        );
    } else {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );
    }

    try {
        return new PDO($dsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        logError('Database connection failed', ['message' => $e->getMessage()]);
        throw $e;
    }
}
