-- Sample data for SIP & SOUL Coffee.
-- Select the coffee_shop_loyalty database in phpMyAdmin before importing.
-- The app must have been opened once so its migrations have created the tables.
-- This file adds demo rows without deleting or updating existing shop data.
-- All demo accounts use the password: CoffeeDemo2026!
-- Remove these demo accounts before using the app with real customers.

START TRANSACTION;

-- The app creates 15 functional settings, including the admin theme color.
-- These 5 extra shop-profile values are demonstration-only metadata.
INSERT IGNORE INTO settings (`key`, value) VALUES
  ('store_currency_code', 'PHP'),
  ('store_timezone', 'Asia/Manila'),
  ('store_contact_email', 'hello@sipandsoul.invalid'),
  ('store_contact_phone', '+639170000000'),
  ('store_address', '24 Acacia Street, Quezon City');

-- Menu starters from the migration plus 16 extra fictional development items
-- make the clean sample menu total 20. Prices remain visibly unconfirmed.
INSERT IGNORE INTO menu_items
  (name, description, category, price_label, image_path, available, qualifies_for_stamp, sort_order)
VALUES
  ('Honey Oat Latte', 'Espresso with steamed milk and a gentle honey-oat finish.', 'Espresso', '₱___', 'assets/images/sip-soul-spanish-latte.jpg', 1, 1, 5),
  ('Calamansi Cold Brew', 'Slow-steeped coffee with a bright citrus note.', 'Cold brew', '₱___', 'assets/images/sip-soul-cold-brew.jpg', 1, 1, 6),
  ('Flat White', 'A double espresso balanced with silky steamed milk.', 'Espresso', '₱___', 'assets/images/sip-soul-spanish-latte.jpg', 1, 1, 7),
  ('Cappuccino', 'Espresso, steamed milk, and a soft layer of foam.', 'Espresso', '₱___', 'assets/images/sip-soul-spanish-latte.jpg', 1, 1, 8),
  ('Caramel Macchiato', 'Espresso and milk finished with a caramel drizzle.', 'Espresso', '₱___', 'assets/images/sip-soul-brown-sugar.jpg', 1, 1, 9),
  ('Vanilla Latte', 'Espresso and milk with a hint of vanilla.', 'Espresso', '₱___', 'assets/images/sip-soul-spanish-latte.jpg', 1, 1, 10),
  ('Signature Mocha', 'Espresso and chocolate blended with steamed milk.', 'Espresso', '₱___', 'assets/images/sip-soul-spanish-latte.jpg', 1, 1, 11),
  ('Iced Matcha Latte', 'Smooth matcha and chilled milk over ice.', 'Non-coffee', '₱___', 'assets/images/sip-soul-brown-sugar.jpg', 1, 1, 12),
  ('Batch Brew', 'A clean, comforting cup brewed fresh throughout the day.', 'Espresso', '₱___', 'assets/images/coffee-americano-alt.jpg', 1, 1, 13),
  ('Iced Americano', 'Espresso poured over cold water and ice.', 'Iced coffee', '₱___', 'assets/images/coffee-americano-alt.jpg', 1, 1, 14),
  ('Hot Chocolate', 'A cozy chocolate drink finished with steamed milk.', 'Non-coffee', '₱___', 'assets/images/sip-soul-spanish-latte.jpg', 1, 1, 15),
  ('Classic Iced Tea', 'Freshly brewed tea served over ice.', 'Non-coffee', '₱___', 'assets/images/sip-soul-cold-brew.jpg', 1, 1, 16),
  ('Chai Latte', 'Warming chai spices blended with steamed milk.', 'Non-coffee', '₱___', 'assets/images/sip-soul-spanish-latte.jpg', 1, 1, 17),
  ('Butter Croissant', 'A flaky, golden pastry for a little something on the side.', 'Pastry', '₱___', 'assets/images/sip-soul-brown-sugar.jpg', 1, 0, 18),
  ('Banana Bread', 'A tender slice of banana bread, baked for the counter.', 'Pastry', '₱___', 'assets/images/sip-soul-brown-sugar.jpg', 1, 0, 19),
  ('Cinnamon Roll', 'Soft, spiced dough finished with a light glaze.', 'Pastry', '₱___', 'assets/images/sip-soul-brown-sugar.jpg', 1, 0, 20);

-- 20 accounts: one owner, three cashiers, and 16 customers.
-- The first three customers have realistic sample balances and tiers that
-- match the sample transaction history below.
INSERT INTO users
  (name, phone, email, password_hash, role, member_code, stamps, lifetime_stamps,
   tier, birthday, referred_by, referral_rewarded, perm_stamp, perm_redeem, active, created_at)
SELECT d.name, d.phone, d.email, d.password_hash, d.role, d.member_code, d.stamps,
       d.lifetime_stamps, d.tier, d.birthday, NULL, 0, d.perm_stamp, d.perm_redeem,
       d.active, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL d.days_ago DAY)
FROM (
  SELECT 'Mara Santos' AS name, '+639000000001' AS phone, 'mara.owner@beanthere.invalid' AS email, '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2' AS password_hash, 'admin' AS role, 'CF2A3B01' AS member_code, 0 AS stamps, 0 AS lifetime_stamps, 'bronze' AS tier, NULL AS birthday, 1 AS perm_stamp, 1 AS perm_redeem, 1 AS active, 300 AS days_ago
  UNION ALL SELECT 'Noah Reyes', '+639000000002', 'noah.cashier@beanthere.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'cashier', 'CF2A3B02', 0, 0, 'bronze', NULL, 1, 1, 1, 250
  UNION ALL SELECT 'Lia Mendoza', '+639000000003', 'lia.cashier@beanthere.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'cashier', 'CF2A3B03', 0, 0, 'bronze', NULL, 1, 0, 1, 190
  UNION ALL SELECT 'Ethan Cruz', '+639000000004', 'ethan.cashier@beanthere.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'cashier', 'CF2A3B04', 0, 0, 'bronze', NULL, 1, 1, 1, 120
  UNION ALL SELECT 'Ava Lim', '+639000000005', 'ava.lim@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B05', 55, 60, 'gold', '1993-04-12', 1, 1, 1, 82
  UNION ALL SELECT 'Lucas Tan', '+639000000006', 'lucas.tan@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B06', 20, 25, 'silver', '1989-11-03', 1, 1, 1, 75
  UNION ALL SELECT 'Mia Flores', '+639000000007', 'mia.flores@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B07', 3, 3, 'bronze', '1998-08-21', 1, 1, 1, 60
  UNION ALL SELECT 'Gabriel Dela Cruz', '+639000000008', 'gabriel.dc@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B08', 0, 0, 'bronze', '1991-02-14', 1, 1, 1, 55
  UNION ALL SELECT 'Sofia Ramos', '+639000000009', 'sofia.ramos@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B09', 0, 0, 'bronze', '1995-06-30', 1, 1, 1, 48
  UNION ALL SELECT 'Daniel Bautista', '+639000000010', 'daniel.bautista@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B10', 0, 0, 'bronze', '1987-12-09', 1, 1, 1, 42
  UNION ALL SELECT 'Chloe Garcia', '+639000000011', 'chloe.garcia@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B11', 0, 0, 'bronze', '2000-03-05', 1, 1, 1, 35
  UNION ALL SELECT 'Mateo Villanueva', '+639000000012', 'mateo.v@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B12', 0, 0, 'bronze', '1992-09-17', 1, 1, 1, 31
  UNION ALL SELECT 'Isabella Aquino', '+639000000013', 'isabella.a@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B13', 0, 0, 'bronze', '1996-01-26', 1, 1, 1, 27
  UNION ALL SELECT 'James Navarro', '+639000000014', 'james.navarro@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B14', 0, 0, 'bronze', '1985-07-08', 1, 1, 1, 24
  UNION ALL SELECT 'Amara Castillo', '+639000000015', 'amara.castillo@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B15', 0, 0, 'bronze', '1999-05-19', 1, 1, 1, 20
  UNION ALL SELECT 'Leo Fernandez', '+639000000016', 'leo.fernandez@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B16', 0, 0, 'bronze', '1990-10-11', 1, 1, 1, 18
  UNION ALL SELECT 'Nina Valdez', '+639000000017', 'nina.valdez@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B17', 0, 0, 'bronze', '1994-04-28', 1, 1, 1, 15
  UNION ALL SELECT 'Enzo Mercado', '+639000000018', 'enzo.mercado@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B18', 0, 0, 'bronze', '2001-02-02', 1, 1, 1, 12
  UNION ALL SELECT 'Hana Soriano', '+639000000019', 'hana.soriano@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B19', 0, 0, 'bronze', '1997-08-16', 1, 1, 1, 8
  UNION ALL SELECT 'Rafael Dominguez', '+639000000020', 'rafael.d@example.invalid', '$2y$10$ELVdGzv8HE9y9a3f1oT3QuNoE.4FaP0daqTiAxlBHngSHZ9SeVMC2', 'customer', 'CF2A3B20', 0, 0, 'bronze', '1988-12-22', 1, 1, 1, 5
) AS d
WHERE NOT EXISTS (
  SELECT 1 FROM users existing
  WHERE existing.member_code = d.member_code OR existing.phone = d.phone OR existing.email = d.email
);

-- Referral links for a handful of customers.
UPDATE users customer
JOIN users referrer ON referrer.member_code = CASE customer.member_code
  WHEN 'CF2A3B08' THEN 'CF2A3B05'
  WHEN 'CF2A3B09' THEN 'CF2A3B05'
  WHEN 'CF2A3B10' THEN 'CF2A3B06'
  WHEN 'CF2A3B11' THEN 'CF2A3B06'
  WHEN 'CF2A3B12' THEN 'CF2A3B07'
  WHEN 'CF2A3B13' THEN 'CF2A3B08'
  WHEN 'CF2A3B14' THEN 'CF2A3B08'
  WHEN 'CF2A3B15' THEN 'CF2A3B09'
  WHEN 'CF2A3B16' THEN 'CF2A3B09'
  WHEN 'CF2A3B17' THEN 'CF2A3B10'
  WHEN 'CF2A3B18' THEN 'CF2A3B10'
  WHEN 'CF2A3B19' THEN 'CF2A3B11'
  WHEN 'CF2A3B20' THEN 'CF2A3B11'
END
SET customer.referred_by = referrer.id
WHERE customer.role = 'customer' AND referrer.role = 'customer'
  AND customer.member_code IN ('CF2A3B08','CF2A3B09','CF2A3B10','CF2A3B11','CF2A3B12','CF2A3B13','CF2A3B14','CF2A3B15','CF2A3B16','CF2A3B17','CF2A3B18','CF2A3B19','CF2A3B20')
  AND customer.referred_by IS NULL;

-- The migration creates Free Pastry and Free Drink; these 18 additional
-- rewards bring the clean database total to 20.
INSERT INTO rewards (name, description, stamps_required)
SELECT d.name, d.description, d.stamps_required
FROM (
  SELECT 'Free Espresso Add-on' AS name, 'Add a single espresso shot to any drink.' AS description, 5 AS stamps_required
  UNION ALL SELECT 'Free Iced Tea', 'A freshly brewed iced tea, any available flavor.', 6
  UNION ALL SELECT 'Free Americano', 'A regular-size hot or iced Americano.', 7
  UNION ALL SELECT 'Free Cookie', 'Choose one cookie from the pastry case.', 4
  UNION ALL SELECT 'Free Latte', 'A regular-size classic latte.', 8
  UNION ALL SELECT 'Free Cold Brew', 'A regular-size house cold brew.', 9
  UNION ALL SELECT 'Free Breakfast Sandwich', 'Any breakfast sandwich from the counter.', 9
  UNION ALL SELECT 'Free Seasonal Drink', 'One regular-size drink from the seasonal menu.', 8
  UNION ALL SELECT 'Free Matcha Latte', 'A regular-size hot or iced matcha latte.', 9
  UNION ALL SELECT 'Free Bag of Coffee Beans', 'A 250 g bag of the house coffee beans.', 9
  UNION ALL SELECT 'Free Brunch Plate', 'One brunch plate from the weekend menu.', 9
  UNION ALL SELECT 'Free Signature Mocha', 'A regular-size signature mocha.', 9
  UNION ALL SELECT 'Free Cinnamon Roll', 'A freshly baked cinnamon roll.', 7
  UNION ALL SELECT 'Free Avocado Toast', 'One serving of classic avocado toast.', 9
  UNION ALL SELECT 'Free Coffee and Pastry', 'A regular coffee paired with any pastry.', 9
  UNION ALL SELECT 'Free Tea Service', 'A pot of loose-leaf tea for one.', 8
  UNION ALL SELECT 'Free Smoothie', 'A regular-size fruit smoothie.', 9
  UNION ALL SELECT 'Free Tote Bag', 'A reusable SIP & SOUL Coffee tote bag.', 9
) AS d
WHERE NOT EXISTS (SELECT 1 FROM rewards existing WHERE existing.name = d.name);

-- 20 shop offers and announcements, with realistic dates and weekday rules.
INSERT INTO promos (title, description, type, multiplier, weekdays, start_date, end_date, active)
SELECT d.title, d.description, d.type, d.multiplier, d.weekdays, d.start_date, d.end_date, d.active
FROM (
  SELECT 'Monday Morning Double Stamps' AS title, 'Start the week with an extra stamp on every purchase.' AS description, 'multiplier' AS type, 2 AS multiplier, '1' AS weekdays, DATE_SUB(CURDATE(), INTERVAL 30 DAY) AS start_date, DATE_ADD(CURDATE(), INTERVAL 180 DAY) AS end_date, 1 AS active
  UNION ALL SELECT 'Tuesday Treat Hour', 'Double stamps on Tuesday visits before 10 a.m.', 'multiplier', 2, '2', DATE_SUB(CURDATE(), INTERVAL 14 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1
  UNION ALL SELECT 'Weekend Coffee Club', 'Triple stamps every Saturday while this offer runs.', 'multiplier', 3, '6', DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 60 DAY), 1
  UNION ALL SELECT 'Bring Your Own Cup', 'A small thank-you for bringing a reusable cup.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 120 DAY), 1
  UNION ALL SELECT 'New Seasonal Menu', 'Try our new honey oat latte and calamansi cold brew.', 'announcement', 1, '', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 45 DAY), 1
  UNION ALL SELECT 'After-School Iced Drinks', 'A little refreshment for the afternoon.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 21 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1
  UNION ALL SELECT 'Wednesday Study Session', 'Double stamps on Wednesday afternoon visits.', 'multiplier', 2, '3', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1
  UNION ALL SELECT 'Friday Friends', 'Bring a friend and enjoy a relaxed start to the weekend.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1
  UNION ALL SELECT 'Early Bird Espresso', 'Double stamps on weekday purchases before 9 a.m.', 'multiplier', 2, '1,2,3,4,5', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 75 DAY), 1
  UNION ALL SELECT 'Sunday Brunch Pairing', 'Weekend brunch plates pair well with our house brew.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 50 DAY), 1
  UNION ALL SELECT 'Local Artist Wall', 'This month, see work by artists from the neighborhood.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 40 DAY), 1
  UNION ALL SELECT 'Gold Member Appreciation', 'A thank-you to our Gold members this month.', 'announcement', 1, '', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1
  UNION ALL SELECT 'Cold Brew Week', 'Double stamps on cold brew orders this week.', 'multiplier', 2, '1,2,3,4,5,6,0', DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 1
  UNION ALL SELECT 'Pastry of the Month', 'Ask the team about this month’s fresh-baked special.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 1
  UNION ALL SELECT 'Latte Art Workshop', 'Join us for a beginner-friendly latte art session.', 'announcement', 1, '', DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 1
  UNION ALL SELECT 'Holiday Gift Beans', 'House-roasted beans make an easy gift for coffee lovers.', 'announcement', 1, '', DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 35 DAY), 1
  UNION ALL SELECT 'August Welcome Offer', 'Thanks for visiting during our opening month.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 120 DAY), DATE_SUB(CURDATE(), INTERVAL 90 DAY), 0
  UNION ALL SELECT 'Spring Tasting Weekend', 'A past tasting event featuring three single-origin brews.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 200 DAY), DATE_SUB(CURDATE(), INTERVAL 198 DAY), 0
  UNION ALL SELECT 'Thursday Coffee Flight', 'A past three-cup tasting for curious coffee drinkers.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 80 DAY), DATE_SUB(CURDATE(), INTERVAL 75 DAY), 0
  UNION ALL SELECT 'Community Clean-up Morning', 'Thanks to everyone who joined our neighborhood clean-up.', 'announcement', 1, '', DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 44 DAY), 0
) AS d
WHERE NOT EXISTS (SELECT 1 FROM promos existing WHERE existing.title = d.title);

-- Paused, clearly marked examples for the redeemable promotion feature.
-- Admins should review business terms before activating any of these offers.
INSERT INTO promos
  (title, description, type, multiplier, offer_type, offer_value, offer_details,
   frequency, weekdays, start_date, end_date, active, image_path)
SELECT d.title, d.description, d.type, d.multiplier, d.offer_type, d.offer_value,
       d.offer_details, d.frequency, d.weekdays, d.start_date, d.end_date, d.active, d.image_path
FROM (
  SELECT 'DEMO ONLY - Daily 10% Off' AS title, 'Sample offer only. Review and approve before activating.' AS description, 'redeemable' AS type, 1 AS multiplier, 'percentage' AS offer_type, 10.00 AS offer_value, 'One regular drink per redemption.' AS offer_details, 'daily' AS frequency, '' AS weekdays, NULL AS start_date, NULL AS end_date, 0 AS active, 'assets/images/sip-soul-brown-sugar.jpg' AS image_path
  UNION ALL SELECT 'DEMO ONLY - Weekly Buy One Get One', 'Sample offer only. Review and approve before activating.', 'redeemable', 1, 'bogo', NULL, 'Buy one regular drink and receive one regular drink of equal or lower value.', 'weekly', '', NULL, NULL, 0, 'assets/images/sip-soul-cold-brew.jpg'
  UNION ALL SELECT 'DEMO ONLY - Monthly PHP 50 Off', 'Sample offer only. Review and approve before activating.', 'redeemable', 1, 'fixed', 50.00, 'PHP 50 off one coffee order.', 'monthly', '', NULL, NULL, 0, 'assets/images/sip-soul-spanish-latte.jpg'
  UNION ALL SELECT 'DEMO ONLY - Birthday Month Pastry', 'Sample offer only. Review and approve before activating.', 'redeemable', 1, 'free_item', NULL, 'One pastry during the member birthday month. Birthday must be saved on the account.', 'birthday_month', '', NULL, NULL, 0, 'assets/images/sip-soul-story.jpg'
  UNION ALL SELECT 'DEMO ONLY - First Visit Size Upgrade', 'Sample offer only. Review and approve before activating.', 'redeemable', 1, 'custom', NULL, 'One size upgrade on a drink, redeemable once per account.', 'once', '', NULL, NULL, 0, 'assets/images/sip-soul-hero.jpg'
) AS d
WHERE NOT EXISTS (SELECT 1 FROM promos existing WHERE existing.title = d.title);

-- 20 transaction records: 18 purchase visits and two redemptions.
-- The sample balances above reconcile with these entries.
INSERT INTO transactions (user_id, staff_id, type, amount, reward_id, reward_name, note, purchase_ref, menu_item_id, created_at)
SELECT u.id, s.id, d.type, d.amount,
       (SELECT r.id FROM rewards r WHERE r.name = d.reward_name LIMIT 1),
       d.reward_name, d.note, d.purchase_ref, m.id, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL d.days_ago DAY)
FROM (
  SELECT 'CF2A3B05' AS user_code, 'CF2A3B02' AS staff_code, 'stamp' AS type, 5 AS amount, NULL AS reward_name, 'Visit 01: flat white and croissant' AS note, 72 AS days_ago, 'DEMO-0001' AS purchase_ref, 'Flat White' AS menu_item_name
  UNION ALL SELECT 'CF2A3B05','CF2A3B03','stamp',5,NULL,'Visit 02: cappuccino and banana bread',66,'DEMO-0002','Cappuccino'
  UNION ALL SELECT 'CF2A3B05','CF2A3B02','stamp',5,NULL,'Visit 03: iced latte and breakfast roll',59,'DEMO-0003','Brown Sugar Iced Latte'
  UNION ALL SELECT 'CF2A3B05','CF2A3B04','stamp',5,NULL,'Visit 04: two lattes for the morning meeting',45,'DEMO-0004','Spanish Latte'
  UNION ALL SELECT 'CF2A3B05','CF2A3B03','stamp',5,NULL,'Visit 05: americano and almond croissant',33,'DEMO-0005','Classic Americano'
  UNION ALL SELECT 'CF2A3B05','CF2A3B02','stamp',5,NULL,'Visit 06: cold brew and cinnamon roll',20,'DEMO-0006','Caramel Cloud Cold Brew'
  UNION ALL SELECT 'CF2A3B05','CF2A3B04','stamp',5,NULL,'Visit 07: cappuccino and blueberry muffin',14,'DEMO-0007','Cappuccino'
  UNION ALL SELECT 'CF2A3B05','CF2A3B03','stamp',5,NULL,'Visit 08: oat latte and cheese bun',9,'DEMO-0008','Honey Oat Latte'
  UNION ALL SELECT 'CF2A3B05','CF2A3B02','stamp',5,NULL,'Visit 09: mocha and chocolate cookie',5,'DEMO-0009','Signature Mocha'
  UNION ALL SELECT 'CF2A3B05','CF2A3B04','stamp',5,NULL,'Visit 10: batch brew and avocado toast',3,'DEMO-0010','Batch Brew'
  UNION ALL SELECT 'CF2A3B05','CF2A3B03','stamp',5,NULL,'Visit 11: iced americano and pastry',2,'DEMO-0011','Iced Americano'
  UNION ALL SELECT 'CF2A3B05','CF2A3B02','stamp',5,NULL,'Visit 12: two cappuccinos to share',1,'DEMO-0012','Cappuccino'
  UNION ALL SELECT 'CF2A3B06','CF2A3B03','stamp',5,NULL,'Visit 01: vanilla latte and butter croissant',62,'DEMO-0013','Vanilla Latte'
  UNION ALL SELECT 'CF2A3B06','CF2A3B02','stamp',5,NULL,'Visit 02: iced matcha and lemon loaf',48,'DEMO-0014','Iced Matcha Latte'
  UNION ALL SELECT 'CF2A3B06','CF2A3B04','stamp',5,NULL,'Visit 03: flat white and ham sandwich',30,'DEMO-0015','Flat White'
  UNION ALL SELECT 'CF2A3B06','CF2A3B03','stamp',5,NULL,'Visit 04: cold brew and cinnamon roll',17,'DEMO-0016','Calamansi Cold Brew'
  UNION ALL SELECT 'CF2A3B06','CF2A3B02','stamp',5,NULL,'Visit 05: latte and chocolate chip cookie',7,'DEMO-0017','Caramel Macchiato'
  UNION ALL SELECT 'CF2A3B07','CF2A3B04','stamp',3,NULL,'Afternoon visit: iced tea and oatmeal cookie',4,'DEMO-0018','Classic Iced Tea'
  UNION ALL SELECT 'CF2A3B05','CF2A3B02','redeem',-5,'Free Drink','Redeemed: Free Drink',0,NULL,NULL
  UNION ALL SELECT 'CF2A3B06','CF2A3B03','redeem',-5,'Free Pastry','Redeemed: Free Pastry',3,NULL,NULL
) AS d
JOIN users u ON u.member_code = d.user_code AND u.role = 'customer'
JOIN users s ON s.member_code = d.staff_code AND s.role IN ('cashier', 'admin')
LEFT JOIN menu_items m ON m.name = d.menu_item_name
WHERE NOT EXISTS (
  SELECT 1 FROM transactions existing
  WHERE existing.user_id = u.id AND existing.type = d.type AND existing.note = d.note
);

-- 20 customer notifications: one welcome per customer plus four activity notes.
INSERT INTO notifications (user_id, title, body, is_read, created_at)
SELECT u.id, d.title, d.body, d.is_read, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL d.days_ago DAY)
FROM (
  SELECT 'CF2A3B05' AS user_code, 'Welcome to the club' AS title, 'Show your member code at the counter to collect your first stamp.' AS body, 1 AS is_read, 80 AS days_ago
  UNION ALL SELECT 'CF2A3B06','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,73
  UNION ALL SELECT 'CF2A3B07','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,59
  UNION ALL SELECT 'CF2A3B08','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,54
  UNION ALL SELECT 'CF2A3B09','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,47
  UNION ALL SELECT 'CF2A3B10','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,41
  UNION ALL SELECT 'CF2A3B11','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,34
  UNION ALL SELECT 'CF2A3B12','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,30
  UNION ALL SELECT 'CF2A3B13','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,26
  UNION ALL SELECT 'CF2A3B14','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,23
  UNION ALL SELECT 'CF2A3B15','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,19
  UNION ALL SELECT 'CF2A3B16','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,17
  UNION ALL SELECT 'CF2A3B17','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,14
  UNION ALL SELECT 'CF2A3B18','Welcome to the club','Show your member code at the counter to collect your first stamp.',1,11
  UNION ALL SELECT 'CF2A3B19','Welcome to the club','Show your member code at the counter to collect your first stamp.',0,7
  UNION ALL SELECT 'CF2A3B20','Welcome to the club','Show your member code at the counter to collect your first stamp.',0,4
  UNION ALL SELECT 'CF2A3B05','A reward is ready','You have enough stamps for Free Drink. Let us know next time.',0,1
  UNION ALL SELECT 'CF2A3B06','A reward is ready','You have enough stamps for Free Pastry. Let us know next time.',1,3
  UNION ALL SELECT 'CF2A3B05','New coffee-club level','You reached Gold. Thanks for making us part of your routine.',1,20
  UNION ALL SELECT 'CF2A3B06','New coffee-club level','You reached Silver. Thanks for making us part of your routine.',1,30
) AS d
JOIN users u ON u.member_code = d.user_code AND u.role = 'customer'
WHERE NOT EXISTS (
  SELECT 1 FROM notifications existing
  WHERE existing.user_id = u.id AND existing.title = d.title AND existing.body = d.body
);

COMMIT;

-- On a freshly initialized database, each app data table now has 20 rows:
-- users, rewards, settings, transactions, promos, menu_items, and notifications.
