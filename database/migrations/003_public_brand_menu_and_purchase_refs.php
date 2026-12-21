<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE menu_items (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(100) NOT NULL,
          description VARCHAR(255) NOT NULL,
          category VARCHAR(32) NOT NULL,
          price_label VARCHAR(32) NOT NULL DEFAULT '₱___',
          image_path VARCHAR(255) NOT NULL,
          available TINYINT(1) NOT NULL DEFAULT 1,
          qualifies_for_stamp TINYINT(1) NOT NULL DEFAULT 1,
          sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY uq_menu_items_name (name),
          INDEX idx_menu_items_available_order (available, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec('ALTER TABLE users ADD UNIQUE KEY uq_users_email (email)');
    $pdo->exec('ALTER TABLE transactions ADD COLUMN purchase_ref VARCHAR(64) NULL AFTER note');
    $pdo->exec('ALTER TABLE transactions ADD COLUMN menu_item_id BIGINT UNSIGNED NULL AFTER purchase_ref');
    $pdo->exec('ALTER TABLE transactions ADD UNIQUE KEY uq_transactions_purchase_ref (purchase_ref)');
    $pdo->exec(
        'ALTER TABLE transactions ADD CONSTRAINT fk_transactions_menu_item
         FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL'
    );

    $menuItems = [
        ['Brown Sugar Iced Latte', 'Smooth espresso, chilled milk, and a mellow brown sugar finish.', 'Iced coffee', 'assets/images/sip-soul-brown-sugar.jpg', 1],
        ['Caramel Cloud Cold Brew', 'Slow-steeped coffee topped with a light caramel cream.', 'Cold brew', 'assets/images/sip-soul-cold-brew.jpg', 2],
        ['Spanish Latte', 'Bold espresso balanced with creamy, lightly sweet milk.', 'Espresso', 'assets/images/sip-soul-spanish-latte.jpg', 3],
        ['Classic Americano', 'Clean, rich espresso flavor, served hot or over ice.', 'Espresso', 'assets/images/coffee-americano-alt.jpg', 4],
    ];
    $insertMenuItem = $pdo->prepare(
        'INSERT IGNORE INTO menu_items (name, description, category, price_label, image_path, available, qualifies_for_stamp, sort_order)
         VALUES (?, ?, ?, ?, ?, 1, 1, ?)'
    );
    foreach ($menuItems as [$name, $description, $category, $imagePath, $sortOrder]) {
        $insertMenuItem->execute([$name, $description, $category, '₱___', $imagePath, $sortOrder]);
    }

    $settings = [
        'card_goal' => '9',
        'reward_rollover_mode' => 'rollover',
        'campaign_start_date' => '',
        'campaign_end_date' => '',
        'reward_eligibility_note' => 'Stamps are added after a staff-verified purchase of a qualifying drink.',
    ];
    $insertSetting = $pdo->prepare('INSERT IGNORE INTO settings (`key`, value) VALUES (?, ?)');
    foreach ($settings as $key => $value) {
        $insertSetting->execute([$key, $value]);
    }

    $pdo->exec("UPDATE settings SET value = 'SIP & SOUL' WHERE `key` = 'shop_name' AND value IN ('Bean There Coffee', 'BeanCoffee')");
    $pdo->exec("UPDATE settings SET value = '9' WHERE `key` = 'card_goal' AND value = '10'");
    $pdo->exec("UPDATE rewards SET stamps_required = 9 WHERE name = 'Free Drink' AND stamps_required = 10");
};
