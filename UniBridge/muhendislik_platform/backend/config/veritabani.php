<?php
declare(strict_types=1);

// Environment variables take precedence over a local, git-ignored .env.
function ubEnv(string $key, ?string $default = null): ?string {
    static $local = null;
    if ($local === null) {
        $file = dirname(__DIR__) . '/.env';
        $local = is_readable($file) ? parse_ini_file($file, false, INI_SCANNER_RAW) : [];
        if (!is_array($local)) $local = [];
    }
    $value = getenv($key);
    return $value !== false ? $value : ($local[$key] ?? $default);
}

define('DB_HOST', ubEnv('DB_HOST', '127.0.0.1'));
define('DB_PORT', ubEnv('DB_PORT', '3306'));
define('DB_NAME', ubEnv('DB_NAME', 'muhendislik_platform'));
define('DB_USER', ubEnv('DB_USER', 'unibridge'));
define('DB_PASS', ubEnv('DB_PASS', ''));
define('DB_CHARSET', 'utf8mb4');
define('TOKEN_GECERLILIK', 7 * 24 * 60 * 60);
define('TOKEN_MAX_AGE', 30 * 24 * 60 * 60);
define('IZIN_VERILEN_DOMAIN', ubEnv('APP_ALLOWED_ORIGIN', ''));
date_default_timezone_set('UTC');

function baglan(): PDO {
    static $baglanti = null;
    if ($baglanti !== null) return $baglanti;
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    $baglanti = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $baglanti->exec("SET time_zone = '+00:00'");
    return $baglanti;
}
