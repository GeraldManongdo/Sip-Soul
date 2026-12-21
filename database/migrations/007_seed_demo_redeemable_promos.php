<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $offers = [
        [
            'DEMO ONLY - Daily 10% Off',
            'Sample offer only. Review and approve before activating.',
            'percentage',
            10.00,
            'One regular drink per redemption.',
            'daily',
            'assets/images/sip-soul-brown-sugar.jpg',
        ],
        [
            'DEMO ONLY - Weekly Buy One Get One',
            'Sample offer only. Review and approve before activating.',
            'bogo',
            null,
            'Buy one regular drink and receive one regular drink of equal or lower value.',
            'weekly',
            'assets/images/sip-soul-cold-brew.jpg',
        ],
        [
            'DEMO ONLY - Monthly PHP 50 Off',
            'Sample offer only. Review and approve before activating.',
            'fixed',
            50.00,
            'PHP 50 off one coffee order.',
            'monthly',
            'assets/images/sip-soul-spanish-latte.jpg',
        ],
        [
            'DEMO ONLY - Birthday Month Pastry',
            'Sample offer only. Review and approve before activating.',
            'free_item',
            null,
            'One pastry during the member birthday month. Birthday must be saved on the account.',
            'birthday_month',
            'assets/images/sip-soul-story.jpg',
        ],
        [
            'DEMO ONLY - First Visit Size Upgrade',
            'Sample offer only. Review and approve before activating.',
            'custom',
            null,
            'One size upgrade on a drink, redeemable once per account.',
            'once',
            'assets/images/sip-soul-hero.jpg',
        ],
    ];
    $exists = $pdo->prepare('SELECT id FROM promos WHERE title = ? LIMIT 1');
    $insert = $pdo->prepare(
        "INSERT INTO promos
         (title, description, type, multiplier, offer_type, offer_value, offer_details, frequency, weekdays, active, image_path)
         VALUES (?, ?, 'redeemable', 1, ?, ?, ?, ?, '', 0, ?)"
    );

    foreach ($offers as [$title, $description, $offerType, $offerValue, $details, $frequency, $imagePath]) {
        $exists->execute([$title]);
        if (!$exists->fetchColumn()) {
            $insert->execute([$title, $description, $offerType, $offerValue, $details, $frequency, $imagePath]);
        }
    }
};
