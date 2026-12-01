<?php
// Shared API helpers. All write actions require an authenticated session and CSRF token.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once dirname(__DIR__) . '/includes/db.php';

function hpl_api_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function hpl_api_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

function hpl_api_require_member(): int
{
    if (empty($_SESSION['member_id'])) {
        hpl_api_json(['ok' => false, 'message' => 'Please log in again.'], 401);
    }
    return (int)$_SESSION['member_id'];
}

function hpl_api_require_admin(): void
{
    if (empty($_SESSION['is_admin'])) {
        hpl_api_json(['ok' => false, 'message' => 'Administrator login required.'], 401);
    }
}

function hpl_api_check_csrf(): void
{
    $sent = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string)($_SESSION['hpl_csrf_token'] ?? '');
    if ($sent === '' || $expected === '' || !hash_equals($expected, $sent)) {
        hpl_api_json(['ok' => false, 'message' => 'Security token expired. Refresh the page and try again.'], 403);
    }
}

function hpl_api_text(mixed $value, int $maxLength = 180): string
{
    $value = trim((string)$value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }
    return substr($value, 0, $maxLength);
}

function hpl_api_date_days(string $date): int
{
    try {
        $today = new DateTimeImmutable('today');
        $target = new DateTimeImmutable($date . ' 00:00:00');
        return (int)$today->diff($target)->format('%r%a');
    } catch (Throwable $e) {
        return 0;
    }
}
