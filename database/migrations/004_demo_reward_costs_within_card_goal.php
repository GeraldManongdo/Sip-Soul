<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "UPDATE rewards SET stamps_required = CASE name
          WHEN 'Free Latte' THEN 8
          WHEN 'Free Cold Brew' THEN 9
          WHEN 'Free Breakfast Sandwich' THEN 9
          WHEN 'Free Seasonal Drink' THEN 8
          WHEN 'Free Matcha Latte' THEN 9
          WHEN 'Free Bag of Coffee Beans' THEN 9
          WHEN 'Free Brunch Plate' THEN 9
          WHEN 'Free Signature Mocha' THEN 9
          WHEN 'Free Avocado Toast' THEN 9
          WHEN 'Free Coffee and Pastry' THEN 9
          WHEN 'Free Tea Service' THEN 8
          WHEN 'Free Smoothie' THEN 9
          WHEN 'Free Tote Bag' THEN 9
          ELSE stamps_required
        END
        WHERE name IN (
          'Free Latte', 'Free Cold Brew', 'Free Breakfast Sandwich', 'Free Seasonal Drink',
          'Free Matcha Latte', 'Free Bag of Coffee Beans', 'Free Brunch Plate',
          'Free Signature Mocha', 'Free Avocado Toast', 'Free Coffee and Pastry',
          'Free Tea Service', 'Free Smoothie', 'Free Tote Bag'
        ) AND stamps_required > 9
        AND description IN (
          'A regular-size classic latte.', 'A regular-size house cold brew.',
          'Any breakfast sandwich from the counter.',
          'One regular-size drink from the seasonal menu.',
          'A regular-size hot or iced matcha latte.',
          'A 250 g bag of the house coffee beans.',
          'One brunch plate from the weekend menu.',
          'A regular-size signature mocha.',
          'One serving of classic avocado toast.',
          'A regular coffee paired with any pastry.',
          'A pot of loose-leaf tea for one.',
          'A regular-size fruit smoothie.',
          'A reusable Bean There Coffee tote bag.',
          'A reusable SIP & SOUL Coffee tote bag.'
        )"
    );
};
