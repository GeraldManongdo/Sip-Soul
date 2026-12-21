<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    [$path, $query] = array_pad(explode('?', $path, 2), 2, '');
    $parts = array_filter(explode('/', trim($path, '/')), 'strlen');
    $encoded = implode('/', array_map('rawurlencode', $parts));
    $base = BASE_URL . ($encoded === '' ? '' : '/' . $encoded);
    if ($base === '') {
        $base = '/';
    }
    return $base . ($query === '' ? '' : '?' . $query);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Your session expired. Reload the page and try again.');
    }
}

function flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $statement = db()->prepare('SELECT * FROM users WHERE id = ? AND active = 1');
    $statement->execute([(int) $_SESSION['user_id']]);
    $user = $statement->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Please sign in to continue.', 'warning');
        redirect('pages/login.php');
    }
    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        flash('That area is not available to your account.', 'warning');
        redirect(match ($user['role']) {
            'admin' => 'pages/admin.php',
            'cashier' => 'pages/counter.php',
            default => 'pages/card.php',
        });
    }
    return $user;
}

function setting(string $key, string $fallback = ''): string
{
    $statement = db()->prepare('SELECT value FROM settings WHERE `key` = ?');
    $statement->execute([$key]);
    $value = $statement->fetchColumn();
    return $value === false ? $fallback : (string) $value;
}

function theme_color(): string
{
    $color = setting('theme_color', '#B96F32');
    return preg_match('/\A#[0-9a-fA-F]{6}\z/', $color) ? $color : '#B96F32';
}

function valid_http_url(string $value): bool
{
    if (filter_var($value, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    return in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function save_setting(string $key, string|int $value): void
{
    $statement = db()->prepare(
        'INSERT INTO settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)'
    );
    $statement->execute([$key, (string) $value]);
}

function make_member_code(): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    do {
        $bytes = random_bytes(6);
        $code = 'CF';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[ord($bytes[$i]) % strlen($alphabet)];
        }
        $check = db()->prepare('SELECT 1 FROM users WHERE member_code = ?');
        $check->execute([$code]);
    } while ($check->fetchColumn());
    return $code;
}

function add_notification(int $userId, string $title, string $body): void
{
    $statement = db()->prepare('INSERT INTO notifications (user_id, title, body) VALUES (?, ?, ?)');
    $statement->execute([$userId, $title, $body]);
}

function local_day_range(): array
{
    $offset = (int) (getenv('TZ_OFFSET_HOURS') ?: 8);
    $zone = new DateTimeZone(sprintf('%+03d:00', $offset));
    $localStart = new DateTimeImmutable('today', $zone);
    $utcStart = $localStart->setTimezone(new DateTimeZone('UTC'));
    $utcEnd = $localStart->modify('+1 day')->setTimezone(new DateTimeZone('UTC'));
    return [$utcStart->format('Y-m-d H:i:s'), $utcEnd->format('Y-m-d H:i:s')];
}

function tier_for(int $lifetime): string
{
    if ($lifetime >= (int) setting('tier_gold', '60')) {
        return 'gold';
    }
    if ($lifetime >= (int) setting('tier_silver', '25')) {
        return 'silver';
    }
    return 'bronze';
}

function tier_label(string $tier): string
{
    return ucfirst($tier);
}

function shop_today(): string
{
    $offset = (int) (getenv('TZ_OFFSET_HOURS') ?: 8);
    return (new DateTimeImmutable('now', new DateTimeZone(sprintf('%+03d:00', $offset))))->format('Y-m-d');
}

function promo_period_key(array $promo, array $customer): ?string
{
    $today = shop_today();
    if (!(int) ($promo['active'] ?? 0)
        || (($promo['start_date'] ?? null) && $today < $promo['start_date'])
        || (($promo['end_date'] ?? null) && $today > $promo['end_date'])) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $today);
    if (!$date) {
        return null;
    }

    return match ($promo['frequency'] ?? '') {
        'daily' => 'd-' . $date->format('Y-m-d'),
        'weekly' => 'w-' . $date->format('o-W'),
        'monthly' => 'm-' . $date->format('Y-m'),
        'birthday_month' => !empty($customer['birthday'])
            && substr((string) $customer['birthday'], 5, 2) === $date->format('m')
                ? 'b-' . $date->format('Y-m')
                : null,
        'once' => 'once',
        default => null,
    };
}

function promo_offer_label(array $promo): string
{
    return match ($promo['offer_type'] ?? '') {
        'bogo' => 'Buy one, get one',
        'percentage' => rtrim(rtrim(number_format((float) ($promo['offer_value'] ?? 0), 2), '0'), '.') . '% off',
        'fixed' => '₱' . rtrim(rtrim(number_format((float) ($promo['offer_value'] ?? 0), 2), '0'), '.') . ' off',
        'free_item' => 'Free item',
        'custom' => 'Special offer',
        default => 'Promotion',
    };
}

function promo_frequency_label(array $promo): string
{
    return match ($promo['frequency'] ?? '') {
        'daily' => 'Once per day',
        'weekly' => 'Once per week',
        'monthly' => 'Once per month',
        'birthday_month' => 'Once during your birthday month',
        'once' => 'Once per account',
        default => 'No redemption limit set',
    };
}
