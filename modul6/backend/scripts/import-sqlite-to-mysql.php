<?php

declare(strict_types=1);

use Dotenv\Dotenv;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

Dotenv::createImmutable($root)->safeLoad();

if (($_ENV['DB_CONNECTION'] ?? '') !== 'mysql') {
    fwrite(STDERR, "Set DB_CONNECTION=mysql in backend/.env before importing.\n");
    exit(1);
}

$sqlitePath = $argv[1] ?? $root.'/database/database.sqlite';
if (! is_file($sqlitePath)) {
    fwrite(STDERR, "SQLite source database not found: {$sqlitePath}\n");
    exit(1);
}

$tables = ['users', 'media', 'collections', 'collection_media'];
$quoteIdentifier = static fn (string $identifier): string => '`'.str_replace('`', '``', $identifier).'`';

try {
    $source = new PDO('sqlite:'.$sqlitePath, options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
    $port = $_ENV['DB_PORT'] ?? '3306';
    $database = $_ENV['DB_DATABASE'] ?? 'flipplay';
    $username = $_ENV['DB_USERNAME'] ?? 'root';
    $password = $_ENV['DB_PASSWORD'] ?? '';
    $target = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ],
    );

    $tableExists = $target->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $targetCount = $target->prepare('SELECT COUNT(*) FROM '.$quoteIdentifier('users'));

    foreach ($tables as $table) {
        $sourceExists = $source->prepare(
            'SELECT COUNT(*) FROM sqlite_master WHERE type = ? AND name = ?'
        );
        $sourceExists->execute(['table', $table]);
        if ((int) $sourceExists->fetchColumn() === 0) {
            throw new RuntimeException("Source SQLite table '{$table}' is missing.");
        }

        $tableExists->execute([$table]);
        if ((int) $tableExists->fetchColumn() === 0) {
            throw new RuntimeException(
                "MySQL table '{$table}' is missing. Run php artisan migrate before importing."
            );
        }

        $targetCount = $target->query('SELECT COUNT(*) FROM '.$quoteIdentifier($table));
        if ((int) $targetCount->fetchColumn() !== 0) {
            throw new RuntimeException(
                "MySQL table '{$table}' is not empty. Import stopped to protect existing data."
            );
        }
    }

    $target->exec('SET FOREIGN_KEY_CHECKS = 0');
    $target->beginTransaction();

    try {
        foreach ($tables as $table) {
            $sourceColumns = $source->query('PRAGMA table_info('.$quoteIdentifier($table).')')
                ->fetchAll(PDO::FETCH_COLUMN, 1);
            $targetColumns = $target->query('SHOW COLUMNS FROM '.$quoteIdentifier($table))
                ->fetchAll(PDO::FETCH_COLUMN);

            if (array_diff($sourceColumns, $targetColumns) !== []) {
                throw new RuntimeException(
                    "SQLite and MySQL columns differ in '{$table}'. Import stopped."
                );
            }

            $columns = implode(', ', array_map($quoteIdentifier, $sourceColumns));
            $placeholders = implode(', ', array_fill(0, count($sourceColumns), '?'));
            $insert = $target->prepare(
                'INSERT INTO '.$quoteIdentifier($table)." ({$columns}) VALUES ({$placeholders})"
            );
            $imported = 0;

            foreach ($source->query('SELECT * FROM '.$quoteIdentifier($table)) as $row) {
                $insert->execute(array_values($row));
                $imported++;
            }

            echo "{$table}: {$imported} records imported.\n";
        }

        $target->commit();
    } catch (Throwable $error) {
        if ($target->inTransaction()) {
            $target->rollBack();
        }
        throw $error;
    } finally {
        $target->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    echo "SQLite data import completed. The original SQLite file was not modified.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Import failed: {$error->getMessage()}\n");
    exit(1);
}
