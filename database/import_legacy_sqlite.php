<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$legacyFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'coffee-loyalty'
    . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'loyalty.db';
if (!is_file($legacyFile)) {
    fwrite(STDERR, "Legacy database not found: {$legacyFile}\n");
    exit(1);
}
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "PDO_SQLITE is required to read the old database for this one-time import.\n");
    exit(1);
}

$target = db();
$existing = (int) $target->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($existing > 0) {
    fwrite(STDERR, "Import stopped: the MySQL database already has user records. No data was changed.\n");
    exit(1);
}
foreach (['transactions', 'promos', 'notifications'] as $table) {
    if ((int) $target->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn() > 0) {
        fwrite(STDERR, "Import stopped: the MySQL database already has {$table}. No data was changed.\n");
        exit(1);
    }
}

$source = new PDO('sqlite:' . $legacyFile, null, null, [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$tables = ['users', 'rewards', 'settings', 'promos', 'transactions', 'notifications'];
$sourceRows = [];
foreach ($tables as $table) {
    $exists = $source->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = " . $source->quote($table))->fetchColumn();
    $sourceRows[$table] = $exists ? $source->query("SELECT * FROM `{$table}`")->fetchAll() : [];
}

$imported = [];
try {
    $target->beginTransaction();
    $target->exec('DELETE FROM notifications');
    $target->exec('DELETE FROM transactions');
    $target->exec('DELETE FROM promos');
    $target->exec('DELETE FROM users');
    $target->exec('DELETE FROM rewards');
    $target->exec('DELETE FROM settings');

    foreach ($tables as $table) {
        $rows = $sourceRows[$table];
        if (!$rows) {
            $imported[$table] = 0;
            continue;
        }
        $columns = array_map(
            static fn (array $column): string => (string) $column['Field'],
            $target->query("SHOW COLUMNS FROM `{$table}`")->fetchAll()
        );
        if ($table === 'users') {
            $columns = array_values(array_filter($columns, static fn (string $column): bool => $column !== 'referred_by'));
        }

        $rowColumns = array_values(array_intersect(array_keys($rows[0]), $columns));
        if ($table === 'notifications' && isset($rows[0]['read']) && in_array('is_read', $columns, true)) {
            $rowColumns[] = 'is_read';
        }
        $quotedColumns = array_map(static fn (string $column): string => '`' . $column . '`', $rowColumns);
        $statement = $target->prepare(
            "INSERT INTO `{$table}` (" . implode(', ', $quotedColumns) . ')
             VALUES (' . implode(', ', array_fill(0, count($rowColumns), '?')) . ')'
        );

        foreach ($rows as $row) {
            $values = [];
            foreach ($rowColumns as $column) {
                if ($column === 'is_read' && $table === 'notifications') {
                    $values[] = (int) ($row['read'] ?? 0);
                } elseif ($table === 'users' && $column === 'birthday' && ($row[$column] ?? '') === '') {
                    $values[] = null;
                } else {
                    $values[] = $row[$column] ?? null;
                }
            }
            $statement->execute($values);
        }
        $imported[$table] = count($rows);
    }

    $referrals = $sourceRows['users'];
    if ($referrals) {
        $updateReferrer = $target->prepare('UPDATE users SET referred_by = ? WHERE id = ?');
        foreach ($referrals as $row) {
            if (!empty($row['referred_by'])) {
                $updateReferrer->execute([(int) $row['referred_by'], (int) $row['id']]);
            }
        }
    }
    $target->commit();
} catch (Throwable $error) {
    if ($target->inTransaction()) {
        $target->rollBack();
    }
    fwrite(STDERR, "Import failed and was rolled back: {$error->getMessage()}\n");
    exit(1);
}

fwrite(STDOUT, "Legacy SQLite data imported into MySQL:\n");
foreach ($imported as $table => $count) {
    fwrite(STDOUT, "  {$table}: {$count}\n");
}
