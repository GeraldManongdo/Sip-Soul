<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "ALTER TABLE promos
         MODIFY type ENUM('announcement','multiplier','redeemable') NOT NULL DEFAULT 'announcement',
         ADD COLUMN offer_type ENUM('bogo','percentage','fixed','free_item','custom') NULL AFTER multiplier,
         ADD COLUMN offer_value DECIMAL(10,2) NULL AFTER offer_type,
         ADD COLUMN offer_details VARCHAR(255) NULL AFTER offer_value,
         ADD COLUMN frequency ENUM('daily','weekly','monthly','birthday_month','once') NULL AFTER offer_details"
    );
    $pdo->exec(
        "CREATE TABLE promo_redemptions (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          promo_id BIGINT UNSIGNED NOT NULL,
          user_id BIGINT UNSIGNED NOT NULL,
          period_key VARCHAR(24) NOT NULL,
          token_hash CHAR(64) NOT NULL,
          status ENUM('pending','redeemed','expired') NOT NULL DEFAULT 'pending',
          issued_at DATETIME NOT NULL,
          expires_at DATETIME NOT NULL,
          redeemed_at DATETIME NULL,
          redeemed_by BIGINT UNSIGNED NULL,
          UNIQUE KEY uq_promo_redemption_period (promo_id, user_id, period_key),
          UNIQUE KEY uq_promo_redemption_token (token_hash),
          INDEX idx_promo_redemption_status (status, expires_at),
          INDEX idx_promo_redemption_user (user_id, id),
          CONSTRAINT fk_promo_redemptions_promo FOREIGN KEY (promo_id) REFERENCES promos(id),
          CONSTRAINT fk_promo_redemptions_user FOREIGN KEY (user_id) REFERENCES users(id),
          CONSTRAINT fk_promo_redemptions_staff FOREIGN KEY (redeemed_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
};
