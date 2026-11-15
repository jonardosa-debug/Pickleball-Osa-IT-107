<?php
declare(strict_types=1);

/**
 * php scripts/install.php [--fresh]
 * Creates the database, tables and the four courts.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../src/bootstrap.php';

$fresh = in_array('--fresh', $argv ?? [], true);
$cfg = config('db');
$name = (string) $cfg['name'];

$dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], (int) $cfg['port'], $cfg['charset']);
$pdo = new PDO($dsn, (string) $cfg['user'], (string) $cfg['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

if ($fresh) {
    echo "Dropping database {$name}...\n";
    $pdo->exec('DROP DATABASE IF EXISTS `' . str_replace('`', '', $name) . '`');
}

$pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $name) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE `' . str_replace('`', '', $name) . '`');

$sql = (string) file_get_contents(__DIR__ . '/../database/schema.sql');
$sql = preg_replace('/CREATE\s+DATABASE.*?;/is', '', $sql) ?? $sql;
$sql = preg_replace('/USE\s+`?[A-Za-z0-9_]+`?\s*;/i', '', $sql) ?? $sql;

$statements = array_filter(array_map('trim', explode(';', $sql)));
foreach ($statements as $statement) {
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}

$count = (int) $pdo->query('SELECT COUNT(*) FROM courts')->fetchColumn();
if ($count === 0) {
    $insert = $pdo->prepare('INSERT INTO courts (name, hourly_rate, peak_rate, active) VALUES (?, ?, ?, 1)');
    $insert->execute(['Court 1', 200, 260]);
    $insert->execute(['Court 2', 200, 260]);
    $insert->execute(['Court 3', 250, 320]);
    $insert->execute(['Court 4', 250, 320]);
    echo "Seeded 4 courts.\n";
}

echo "Database ready: {$name}\n";
echo "Next: php scripts/seed_demo.php\n";
