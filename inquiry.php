<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    reply(200, ['csrf' => csrf_token()]);
}
require_post_csrf();
function field(string $key, int $max): string
{
    $raw = $_POST[$key] ?? '';
    if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8') ||
        mb_strlen(trim($raw), 'UTF-8') > $max) {
        reply(422, ['error' => 'Check the length and format of each field.']);
    }
    return trim($raw);
}
$name = field('inqName', 100);
$email = field('inqEmail', 150);
$phone = field('inqPhone', 20);
$nation = field('inqNation', 30);
$message = field('inqMessage', 2000);
$nonce = field('requestId', 32);
if (!valid_name($name)) reply(422, ['error' => 'Enter your full name using letters, spaces, periods, apostrophes or hyphens.']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) reply(422, ['error' => 'Enter a valid email address.']);
if (!valid_phone($phone)) reply(422, ['error' => 'Use a phone number with 10 to 13 digits.']);
if (mb_strlen($message, 'UTF-8') < 10) reply(422, ['error' => 'Enter at least 10 characters in your message.']);
if ($nation === 'General / All Nations') $nation = '';
if ($nation !== '' && !in_array($nation, NATIONS, true)) reply(422, ['error' => 'Choose a listed destination.']);
if (!preg_match('/^[a-f0-9]{32}$/D', $nonce)) reply(422, ['error' => 'Please refresh the page before sending.']);

$key = hash('sha256', serialize([$nonce, $name, $email, $phone, $nation, $message]));
try {
    $existing = q('SELECT inquiry_id FROM inquiries WHERE request_key = ?', [$key])->fetchColumn();
    if ($existing) reply(200, ['id' => (int)$existing]);
    if (time() - ($_SESSION['last_inquiry_at'] ?? 0) < 10) {
        reply(429, ['error' => 'Please wait 10 seconds before sending another inquiry.']);
    }
    q('INSERT INTO inquiries (request_key,full_name,email,phone,nation,message) VALUES (?,?,?,?,?,?)
       ON DUPLICATE KEY UPDATE inquiry_id = LAST_INSERT_ID(inquiry_id)',
       [$key,$name,$email,$phone,$nation === '' ? null : $nation,$message]);
    $id = (int)db()->lastInsertId();
    $_SESSION['last_inquiry_at'] = time();
    reply(201, ['id' => $id]);
} catch (PDOException $e) {
    error_log('Inquiry storage error: ' . $e->getCode());
    reply(503, ['error' => 'The inquiry service is unavailable. Please try again later.']);
}
