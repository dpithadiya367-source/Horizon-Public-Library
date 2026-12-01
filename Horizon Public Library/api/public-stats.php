<?php
require_once __DIR__ . '/_common.php';
try {
    $copies = mysqli_query($conn, 'SELECT COALESCE(SUM(copies),0) AS total_copies, COALESCE(SUM(available_copies),0) AS available_copies FROM books WHERE is_active = 1')->fetch_assoc();
    $members = mysqli_query($conn, 'SELECT COUNT(*) AS member_count FROM members')->fetch_assoc();
    $loans = mysqli_query($conn, 'SELECT COUNT(*) AS active_loans FROM loans WHERE returned_at IS NULL')->fetch_assoc();
    hpl_api_json(['ok' => true, 'stats' => [
        'total_copies' => (int)$copies['total_copies'],
        'available_copies' => (int)$copies['available_copies'],
        'member_count' => (int)$members['member_count'],
        'active_loans' => (int)$loans['active_loans']
    ]]);
} catch (Throwable $e) {
    error_log('HPL public stats error: ' . $e->getMessage());
    hpl_api_json(['ok' => false, 'message' => 'Library statistics are temporarily unavailable.'], 500);
}
