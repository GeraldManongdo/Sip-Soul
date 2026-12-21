<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $items = [
        ['Honey Oat Latte', 'Espresso with steamed milk and a gentle honey-oat finish.', 'Espresso', 'assets/images/sip-soul-spanish-latte.jpg', 5],
        ['Calamansi Cold Brew', 'Slow-steeped coffee with a bright citrus note.', 'Cold brew', 'assets/images/sip-soul-cold-brew.jpg', 6],
        ['Flat White', 'A double espresso balanced with silky steamed milk.', 'Espresso', 'assets/images/sip-soul-spanish-latte.jpg', 7],
        ['Cappuccino', 'Espresso, steamed milk, and a soft layer of foam.', 'Espresso', 'assets/images/sip-soul-spanish-latte.jpg', 8],
        ['Caramel Macchiato', 'Espresso and milk finished with a caramel drizzle.', 'Espresso', 'assets/images/sip-soul-brown-sugar.jpg', 9],
        ['Vanilla Latte', 'Espresso and milk with a hint of vanilla.', 'Espresso', 'assets/images/sip-soul-spanish-latte.jpg', 10],
        ['Signature Mocha', 'Espresso and chocolate blended with steamed milk.', 'Espresso', 'assets/images/sip-soul-spanish-latte.jpg', 11],
        ['Iced Matcha Latte', 'Smooth matcha and chilled milk over ice.', 'Non-coffee', 'assets/images/sip-soul-brown-sugar.jpg', 12],
        ['Batch Brew', 'A clean, comforting cup brewed fresh throughout the day.', 'Espresso', 'assets/images/coffee-americano-alt.jpg', 13],
        ['Iced Americano', 'Espresso poured over cold water and ice.', 'Iced coffee', 'assets/images/coffee-americano-alt.jpg', 14],
        ['Hot Chocolate', 'A cozy chocolate drink finished with steamed milk.', 'Non-coffee', 'assets/images/sip-soul-spanish-latte.jpg', 15],
        ['Classic Iced Tea', 'Freshly brewed tea served over ice.', 'Non-coffee', 'assets/images/sip-soul-cold-brew.jpg', 16],
        ['Chai Latte', 'Warming chai spices blended with steamed milk.', 'Non-coffee', 'assets/images/sip-soul-spanish-latte.jpg', 17],
        ['Butter Croissant', 'A flaky, golden pastry for a little something on the side.', 'Pastry', 'assets/images/sip-soul-brown-sugar.jpg', 18, 0],
        ['Banana Bread', 'A tender slice of banana bread, baked for the counter.', 'Pastry', 'assets/images/sip-soul-brown-sugar.jpg', 19, 0],
        ['Cinnamon Roll', 'Soft, spiced dough finished with a light glaze.', 'Pastry', 'assets/images/sip-soul-brown-sugar.jpg', 20, 0],
    ];
    $insert = $pdo->prepare(
        'INSERT IGNORE INTO menu_items
         (name, description, category, price_label, image_path, available, qualifies_for_stamp, sort_order)
         VALUES (?, ?, ?, ?, ?, 1, ?, ?)'
    );
    foreach ($items as $item) {
        [$name, $description, $category, $imagePath, $sortOrder] = $item;
        $qualifies = $item[5] ?? 1;
        $insert->execute([$name, $description, $category, '₱___', $imagePath, $qualifies, $sortOrder]);
    }
};
