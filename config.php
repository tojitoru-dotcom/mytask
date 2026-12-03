<?php
declare(strict_types=1);

session_start();

// Load local .env values when present. Existing server environment variables
// (such as Railway Variables) take priority and are never overwritten.
$envFile = __DIR__ . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);      

        if ($name !== '' && getenv($name) === false) {
            $value = trim($value, " \"'");
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}


function env(string $key, ?string $default = null): ?string {
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }

    return is_string($value) && $value !== '' ? $value : $default;
}

define('DB_HOST', env('MYSQLHOST', env('DB_HOST', '127.0.0.1')));
define('DB_NAME', env('MYSQLDATABASE', env('DB_NAME', 'mytask_db')));
define('DB_USER', env('MYSQLUSER', env('DB_USER', 'root')));
define('DB_PASS', env('MYSQLPASSWORD', env('DB_PASS', '')));
define('DB_PORT', env('MYSQLPORT', env('DB_PORT', '3306')));

const MAX_UPLOAD_BYTES = 10 * 1024 * 1024; // 10 MB

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $sslCa = env('MYSQL_SSL_CA', env('DB_SSL_CA', ''));
    $isTiDBCloud = str_ends_with(strtolower(DB_HOST), '.tidbcloud.com');
    if ($isTiDBCloud || $sslCa !== '') {
        if (!defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            throw new RuntimeException('PDO MySQL TLS support is required for this database connection.');
        }

        if ($sslCa === '') {
            $sslCa = (string) (ini_get('openssl.cafile') ?: ini_get('curl.cainfo'));
        }
        if ($sslCa === '') {
            foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem'] as $candidate) {
                if (is_readable($candidate)) {
                    $sslCa = $candidate;
                    break;
                }
            }
        }
        if ($sslCa === '' || !is_readable($sslCa)) {
            throw new RuntimeException('A readable CA bundle is required for the TiDB Cloud TLS connection. Set MYSQL_SSL_CA to its path.');
        }

        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']['id']);
}

function require_login(): void {
    if (!is_logged_in()) redirect('login.php');
}

function require_role(string $role): void {
    require_login();
    if (($_SESSION['user']['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Silakan kembali dan coba lagi.');
    }
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function current_user(): array {
    return $_SESSION['user'] ?? [];
}
