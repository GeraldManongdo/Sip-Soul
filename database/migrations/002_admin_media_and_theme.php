<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec('ALTER TABLE rewards ADD COLUMN image_path VARCHAR(255) NULL AFTER description');
    $pdo->exec('ALTER TABLE promos ADD COLUMN image_path VARCHAR(255) NULL AFTER description');
    $pdo->exec("INSERT IGNORE INTO settings (`key`, value) VALUES ('theme_color', '#875f43')");
};
