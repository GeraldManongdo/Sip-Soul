<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $statements = [
        "CREATE TABLE IF NOT EXISTS users (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(80) NOT NULL,
          phone VARCHAR(20) NOT NULL UNIQUE,
          email VARCHAR(254) NULL,
          password_hash VARCHAR(255) NOT NULL,
          role ENUM('customer','cashier','admin') NOT NULL DEFAULT 'customer',
          member_code VARCHAR(12) NOT NULL UNIQUE,
          stamps INT NOT NULL DEFAULT 0,
          lifetime_stamps INT NOT NULL DEFAULT 0,
          tier ENUM('bronze','silver','gold') NOT NULL DEFAULT 'bronze',
          birthday DATE NULL,
          birthday_claimed_year SMALLINT UNSIGNED NULL,
          referred_by BIGINT UNSIGNED NULL,
          referral_rewarded TINYINT(1) NOT NULL DEFAULT 0,
          perm_stamp TINYINT(1) NOT NULL DEFAULT 1,
          perm_redeem TINYINT(1) NOT NULL DEFAULT 1,
          active TINYINT(1) NOT NULL DEFAULT 1,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_users_role_active (role, active),
          CONSTRAINT fk_users_referrer FOREIGN KEY (referred_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS rewards (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(100) NOT NULL,
          description VARCHAR(255) NULL,
          stamps_required SMALLINT UNSIGNED NOT NULL,
          active TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS settings (
          `key` VARCHAR(80) NOT NULL PRIMARY KEY,
          value TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS transactions (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          user_id BIGINT UNSIGNED NOT NULL,
          staff_id BIGINT UNSIGNED NULL,
          type ENUM('stamp','redeem','bonus','adjust') NOT NULL,
          amount INT NOT NULL,
          reward_id BIGINT UNSIGNED NULL,
          reward_name VARCHAR(100) NULL,
          note VARCHAR(255) NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_tx_user_date (user_id, created_at),
          INDEX idx_tx_date (created_at),
          CONSTRAINT fk_transactions_user FOREIGN KEY (user_id) REFERENCES users(id),
          CONSTRAINT fk_transactions_staff FOREIGN KEY (staff_id) REFERENCES users(id),
          CONSTRAINT fk_transactions_reward FOREIGN KEY (reward_id) REFERENCES rewards(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS promos (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          title VARCHAR(80) NOT NULL,
          description VARCHAR(255) NULL,
          type ENUM('announcement','multiplier') NOT NULL DEFAULT 'announcement',
          multiplier TINYINT UNSIGNED NOT NULL DEFAULT 1,
          weekdays VARCHAR(20) NOT NULL DEFAULT '',
          start_date DATE NULL,
          end_date DATE NULL,
          active TINYINT(1) NOT NULL DEFAULT 1,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS notifications (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          user_id BIGINT UNSIGNED NOT NULL,
          title VARCHAR(120) NOT NULL,
          body TEXT NULL,
          is_read TINYINT(1) NOT NULL DEFAULT 0,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_notifications_user (user_id, is_read, id),
          CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "INSERT IGNORE INTO settings (`key`, value) VALUES
          ('shop_name', 'Bean There Coffee'),
          ('card_goal', '10'),
          ('max_stamps_per_visit', '5'),
          ('max_stamps_per_day', '5'),
          ('tier_silver', '25'),
          ('tier_gold', '60'),
          ('tier_silver_bonus', '2'),
          ('tier_gold_bonus', '3'),
          ('birthday_reward_name', 'Free birthday drink'),
          ('referral_bonus_stamps', '1')",
        "INSERT INTO rewards (name, description, stamps_required)
         SELECT 'Free Pastry', 'Any pastry from the counter', 5
         WHERE NOT EXISTS (SELECT 1 FROM rewards WHERE name = 'Free Pastry')",
        "INSERT INTO rewards (name, description, stamps_required)
         SELECT 'Free Drink', 'Any regular-size drink', 10
         WHERE NOT EXISTS (SELECT 1 FROM rewards WHERE name = 'Free Drink')",
    ];

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
};
