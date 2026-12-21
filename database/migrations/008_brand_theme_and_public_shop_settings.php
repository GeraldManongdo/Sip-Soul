<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec("UPDATE settings SET value = '#B96F32' WHERE `key` = 'theme_color'");

    $insert = $pdo->prepare('INSERT IGNORE INTO settings (`key`, value) VALUES (?, ?)');
    foreach ([
        'shop_address',
        'shop_phone',
        'shop_email',
        'shop_hours',
        'shop_instagram_url',
        'shop_facebook_url',
    ] as $key) {
        $insert->execute([$key, '']);
    }
};
