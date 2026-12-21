<?php
declare(strict_types=1);

function initialize_database(PDO $pdo): void
{
    $lockName = 'coffee_shop_migrations_' . substr(sha1((string) $pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 40);
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 10)');
    $lock->execute([$lockName]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException('Could not acquire the database migration lock.');
    }

    try {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                migration VARCHAR(255) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $applied = $pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $applied = array_fill_keys($applied, true);
        $migrationFiles = glob(__DIR__ . '/migrations/*.php');
        if ($migrationFiles === false) {
            throw new RuntimeException('Could not read database migration files.');
        }
        sort($migrationFiles, SORT_STRING);

        $record = $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (?)');
        foreach ($migrationFiles as $migrationFile) {
            $migration = basename($migrationFile);
            if (isset($applied[$migration])) {
                continue;
            }

            $runMigration = require $migrationFile;
            if (!is_callable($runMigration)) {
                throw new RuntimeException("Migration {$migration} must return a callable.");
            }
            $runMigration($pdo);
            $record->execute([$migration]);
        }
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
}
