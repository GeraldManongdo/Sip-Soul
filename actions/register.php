<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/register.php');
}
verify_csrf();

$name = trim((string) ($_POST['name'] ?? ''));
$phone = preg_replace('/[\s\-()]/', '', (string) ($_POST['phone'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$birthday = trim((string) ($_POST['birthday'] ?? '')) ?: null;
$referralCode = strtoupper(trim((string) ($_POST['referral_code'] ?? '')));

if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
    flash('Please enter your name.', 'error');
    redirect('pages/register.php');
}
if (!preg_match('/^\+?\d{7,15}$/', $phone)) {
    flash('Enter a valid phone number.', 'error');
    redirect('pages/register.php');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
    flash('Enter a valid email address.', 'error');
    redirect('pages/register.php');
}
if (strlen($password) < 8) {
    flash('Use a password with at least 8 characters.', 'error');
    redirect('pages/register.php');
}
if ($birthday !== null) {
    $parsedBirthday = DateTimeImmutable::createFromFormat('!Y-m-d', $birthday);
    if (!$parsedBirthday || $parsedBirthday->format('Y-m-d') !== $birthday || $birthday > shop_today() || $birthday < '1900-01-01') {
        flash('Please enter a valid birthday.', 'error');
        redirect('pages/register.php');
    }
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $duplicate = $pdo->prepare('SELECT id FROM users WHERE phone = ? OR email = ? LIMIT 1');
    $duplicate->execute([$phone, $email]);
    if ($duplicate->fetchColumn()) {
        $pdo->rollBack();
        flash('That phone number or email already has a card. Try signing in instead.', 'error');
        redirect('pages/login.php');
    }

    $referrerId = null;
    if ($referralCode !== '') {
        $referrer = $pdo->prepare("SELECT id FROM users WHERE member_code = ? AND role = 'customer' AND active = 1");
        $referrer->execute([$referralCode]);
        $referrerId = $referrer->fetchColumn();
        if (!$referrerId) {
            $pdo->rollBack();
            flash('We could not find that invite code. Check it or leave it blank.', 'error');
            redirect('pages/register.php');
        }
    }

    $insert = $pdo->prepare(
        "INSERT INTO users (name, phone, email, password_hash, role, member_code, birthday, referred_by)
         VALUES (?, ?, ?, ?, 'customer', ?, ?, ?)"
    );
    $insert->execute([
        $name,
        $phone,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        make_member_code(),
        $birthday,
        $referrerId ?: null,
    ]);
    $userId = (int) $pdo->lastInsertId();
    $welcome = $pdo->prepare('INSERT INTO notifications (user_id, title, body) VALUES (?, ?, ?)');
    $welcome->execute([$userId, 'Welcome to the club', 'Show your member code at the counter to collect your first stamp.']);
    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    redirect('pages/card.php');
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($error->errorInfo[1] ?? null) === 1062) {
        flash('That phone number or email already has a card. Try signing in instead.', 'error');
        redirect('pages/login.php');
    }
    error_log('Customer registration failed: ' . $error->getMessage());
    flash('We could not create your card just now. Please try again.', 'error');
    redirect('pages/register.php');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Customer registration failed: ' . $error->getMessage());
    flash('We could not create your card just now. Please try again.', 'error');
    redirect('pages/register.php');
}
