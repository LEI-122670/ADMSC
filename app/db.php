<?php
declare(strict_types=1);

/** Configuração de app/config.php (lida uma vez). */
function config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Falta app/config.php (copiar de app/config.example.php).');
        }
        $config = require $file;
    }
    return $config;
}

/** Chave secreta do site (app/config.php → app_key); sem ela, derivada das credenciais da base de dados. */
function app_secret(): string
{
    $c = config();
    return (string) (($c['app_key'] ?? '') ?: hash('sha256', 'admsc|' . json_encode($c['db'] ?? [])));
}

/** Ligação PDO partilhada: exceções em erro e prepared statements nativos. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config()['db'];
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}
