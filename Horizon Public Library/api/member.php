<?php
require_once __DIR__ . '/_common.php';
$memberId = hpl_api_require_member();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function hpl_member_data(mysqli $conn, int $memberId): array
{
    $stmt = mysqli_prepare($conn, "SELECT l.id AS loan_id, l.book_id, b.title, b.author, b.isbn, b.category,
        DATE_FORMAT(l.issue_date, '%Y-%m-%d') AS issue_date,
        DATE_FORMAT(l.due_date, '%Y-%m-%d') AS due_date,
        DATEDIFF(l.due_date, CURDATE()) AS days_until_due
        FROM loans l JOIN books b ON b.id = l.book_id
        WHERE l.member_id = ? AND l.returned_at IS NULL
        ORDER BY l.due_date ASC, l.id ASC");
    mysqli_stmt_bind_param($stmt, 'i', $memberId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $activeLoans = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['loan_id'] = (int)$row['loan_id'];
        $row['book_id'] = (int)$row['book_id'];
        $row['days_until_due'] = (int)$row['days_until_due'];
        $activeLoans[] = $row;
    }
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "SELECT l.id AS loan_id, l.book_id, b.title, b.author, b.isbn, b.category,
        DATE_FORMAT(l.issue_date, '%Y-%m-%d') AS issue_date,
        DATE_FORMAT(l.due_date, '%Y-%m-%d') AS due_date,
        DATE_FORMAT(l.returned_at, '%Y-%m-%d') AS returned_at,
        l.fine_amount
        FROM loans l JOIN books b ON b.id = l.book_id
        WHERE l.member_id = ? ORDER BY l.id DESC LIMIT 100");
    mysqli_stmt_bind_param($stmt, 'i', $memberId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $history = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['loan_id'] = (int)$row['loan_id'];
        $row['book_id'] = (int)$row['book_id'];
        $row['fine_amount'] = (int)$row['fine_amount'];
        $history[] = $row;
    }
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "SELECT r.id AS reservation_id, r.book_id, b.title, b.author, b.isbn, b.category,
        r.status, DATE_FORMAT(r.created_at, '%Y-%m-%d %H:%i') AS created_at
        FROM reservations r JOIN books b ON b.id = r.book_id
        WHERE r.member_id = ? AND r.status IN ('pending','ready')
        ORDER BY FIELD(r.status, 'ready','pending'), r.created_at ASC");
    mysqli_stmt_bind_param($stmt, 'i', $memberId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $reservations = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['reservation_id'] = (int)$row['reservation_id'];
        $row['book_id'] = (int)$row['book_id'];
        $reservations[] = $row;
    }
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(fine_amount), 0) + COALESCE(SUM(CASE
        WHEN returned_at IS NULL AND due_date < CURDATE() THEN DATEDIFF(CURDATE(), due_date) * 5
        ELSE 0 END), 0) AS total_fine,
        SUM(CASE WHEN returned_at IS NULL THEN 1 ELSE 0 END) AS active_count
        FROM loans WHERE member_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $memberId);
    mysqli_stmt_execute($stmt);
    $stats = mysqli_stmt_get_result($stmt)->fetch_assoc() ?: ['total_fine' => 0, 'active_count' => 0];
    mysqli_stmt_close($stmt);

    $notifications = [];
    $dueSoon = 0;
    foreach ($activeLoans as $loan) {
        $days = $loan['days_until_due'];
        if ($days >= 0 && $days <= 3) {
            $dueSoon++;
        }
        if ($days <= 5) {
            $notifications[] = [
                'loan_id' => $loan['loan_id'],
                'title' => $loan['title'],
                'due_date' => $loan['due_date'],
                'days_until_due' => $days,
                'type' => $days < 0 ? 'overdue' : 'due_soon'
            ];
        }
    }

    return [
        'ok' => true,
        'active_loans' => $activeLoans,
        'history' => $history,
        'reservations' => $reservations,
        'notifications' => $notifications,
        'stats' => [
            'borrowed_count' => (int)($stats['active_count'] ?? 0),
            'due_soon_count' => $dueSoon,
            'fine_amount' => (int)($stats['total_fine'] ?? 0)
        ]
    ];
}

if ($method === 'GET') {
    if (($_GET['action'] ?? 'data') !== 'data') {
        hpl_api_json(['ok' => false, 'message' => 'Unknown action.'], 400);
    }
    hpl_api_json(hpl_member_data($conn, $memberId));
}
if ($method !== 'POST') {
    hpl_api_json(['ok' => false, 'message' => 'Method not allowed.'], 405);
}
hpl_api_check_csrf();
$input = hpl_api_input();
$action = (string)($input['action'] ?? '');

try {
    if ($action === 'borrow') {
        $bookId = filter_var($input['book_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bookId === false) hpl_api_json(['ok' => false, 'message' => 'Invalid book.'], 422);
        $conn->begin_transaction();
        $stmt = mysqli_prepare($conn, 'SELECT id, title, copies, available_copies FROM books WHERE id = ? AND is_active = 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $book = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if (!$book) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'This book is not currently in the catalog.'], 404);
        }
        $stmt = mysqli_prepare($conn, 'SELECT id FROM loans WHERE member_id = ? AND book_id = ? AND returned_at IS NULL LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'ii', $memberId, $bookId);
        mysqli_stmt_execute($stmt);
        $alreadyBorrowed = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if ($alreadyBorrowed) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'You already have this book checked out.'], 409);
        }
        $stmt = mysqli_prepare($conn, "SELECT id, member_id FROM reservations WHERE book_id = ? AND status = 'ready' ORDER BY ready_at ASC, id ASC LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $ready = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if ($ready && (int)$ready['member_id'] !== $memberId) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'This copy is being held for a member who reserved it. Please choose another book.'], 409);
        }
        if ((int)$book['available_copies'] < 1) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'No copies are currently available. Please reserve this book.'], 409);
        }
        $stmt = mysqli_prepare($conn, 'UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0');
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            mysqli_stmt_close($stmt);
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'The last copy was just borrowed. Please reserve this book.'], 409);
        }
        mysqli_stmt_close($stmt);
        $stmt = mysqli_prepare($conn, 'INSERT INTO loans (member_id, book_id, issue_date, due_date) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY))');
        mysqli_stmt_bind_param($stmt, 'ii', $memberId, $bookId);
        mysqli_stmt_execute($stmt);
        $loanId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        $stmt = mysqli_prepare($conn, "UPDATE reservations SET status = 'fulfilled', fulfilled_at = NOW() WHERE member_id = ? AND book_id = ? AND status IN ('pending','ready')");
        mysqli_stmt_bind_param($stmt, 'ii', $memberId, $bookId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $conn->commit();
        hpl_api_json(['ok' => true, 'message' => 'Book issued successfully. It is due in 14 days.', 'loan_id' => $loanId]);
    }

    if ($action === 'return') {
        $loanId = filter_var($input['loan_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($loanId === false) hpl_api_json(['ok' => false, 'message' => 'Invalid loan record.'], 422);
        $conn->begin_transaction();
        $stmt = mysqli_prepare($conn, 'SELECT id, book_id, due_date FROM loans WHERE id = ? AND member_id = ? AND returned_at IS NULL FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'ii', $loanId, $memberId);
        mysqli_stmt_execute($stmt);
        $loan = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if (!$loan) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'Active loan not found. Refresh the page and try again.'], 404);
        }
        $stmt = mysqli_prepare($conn, 'SELECT GREATEST(DATEDIFF(CURDATE(), ?), 0) AS late_days');
        mysqli_stmt_bind_param($stmt, 's', $loan['due_date']);
        mysqli_stmt_execute($stmt);
        $lateDays = (int)mysqli_stmt_get_result($stmt)->fetch_assoc()['late_days'];
        mysqli_stmt_close($stmt);
        $fine = $lateDays * 5;
        $stmt = mysqli_prepare($conn, 'UPDATE loans SET returned_at = CURDATE(), fine_amount = ? WHERE id = ? AND returned_at IS NULL');
        mysqli_stmt_bind_param($stmt, 'ii', $fine, $loanId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $bookId = (int)$loan['book_id'];
        $stmt = mysqli_prepare($conn, 'UPDATE books SET available_copies = LEAST(copies, available_copies + 1) WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        // Make the earliest wait-listed reservation ready when a copy is returned.
        $stmt = mysqli_prepare($conn, "SELECT id FROM reservations WHERE book_id = ? AND status = 'ready' ORDER BY ready_at ASC, id ASC LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $existingReady = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if (!$existingReady) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM reservations WHERE book_id = ? AND status = 'pending' ORDER BY created_at ASC, id ASC LIMIT 1 FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 'i', $bookId);
            mysqli_stmt_execute($stmt);
            $nextReservation = mysqli_stmt_get_result($stmt)->fetch_assoc();
            mysqli_stmt_close($stmt);
            if ($nextReservation) {
                $reservationId = (int)$nextReservation['id'];
                $stmt = mysqli_prepare($conn, "UPDATE reservations SET status = 'ready', ready_at = NOW() WHERE id = ?");
                mysqli_stmt_bind_param($stmt, 'i', $reservationId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        $conn->commit();
        $message = $fine > 0 ? "Book returned. Late fine: ₹{$fine} ({$lateDays} day(s) late)." : 'Book returned successfully. No late fine was added.';
        hpl_api_json(['ok' => true, 'message' => $message, 'fine' => $fine]);
    }

    if ($action === 'reserve') {
        $bookId = filter_var($input['book_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bookId === false) hpl_api_json(['ok' => false, 'message' => 'Invalid book.'], 422);
        $conn->begin_transaction();
        $stmt = mysqli_prepare($conn, 'SELECT id, title, available_copies FROM books WHERE id = ? AND is_active = 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $book = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if (!$book) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'Book not found.'], 404);
        }
        if ((int)$book['available_copies'] > 0) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'A copy is available now. Please borrow it instead of reserving.'], 409);
        }
        $stmt = mysqli_prepare($conn, 'SELECT id FROM loans WHERE member_id = ? AND book_id = ? AND returned_at IS NULL LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'ii', $memberId, $bookId);
        mysqli_stmt_execute($stmt);
        $activeLoan = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if ($activeLoan) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'You already have this book checked out.'], 409);
        }
        $stmt = mysqli_prepare($conn, "SELECT id FROM reservations WHERE member_id = ? AND book_id = ? AND status IN ('pending','ready') LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'ii', $memberId, $bookId);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if ($existing) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'You already have an active reservation for this book.'], 409);
        }
        $stmt = mysqli_prepare($conn, "INSERT INTO reservations (member_id, book_id, status) VALUES (?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, 'ii', $memberId, $bookId);
        mysqli_stmt_execute($stmt);
        $reservationId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        $conn->commit();
        hpl_api_json(['ok' => true, 'message' => 'Reservation added to the waiting list.', 'reservation_id' => $reservationId]);
    }

    if ($action === 'cancel_reservation') {
        $reservationId = filter_var($input['reservation_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($reservationId === false) hpl_api_json(['ok' => false, 'message' => 'Invalid reservation.'], 422);
        $conn->begin_transaction();
        $stmt = mysqli_prepare($conn, "SELECT id, book_id, status FROM reservations WHERE id = ? AND member_id = ? AND status IN ('pending','ready') FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'ii', $reservationId, $memberId);
        mysqli_stmt_execute($stmt);
        $reservation = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if (!$reservation) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'Active reservation not found.'], 404);
        }
        $stmt = mysqli_prepare($conn, "UPDATE reservations SET status = 'cancelled' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $reservationId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($reservation['status'] === 'ready') {
            $bookId = (int)$reservation['book_id'];
            $stmt = mysqli_prepare($conn, "SELECT id FROM reservations WHERE book_id = ? AND status = 'pending' ORDER BY created_at ASC, id ASC LIMIT 1 FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 'i', $bookId);
            mysqli_stmt_execute($stmt);
            $next = mysqli_stmt_get_result($stmt)->fetch_assoc();
            mysqli_stmt_close($stmt);
            if ($next) {
                $nextId = (int)$next['id'];
                $stmt = mysqli_prepare($conn, "UPDATE reservations SET status = 'ready', ready_at = NOW() WHERE id = ?");
                mysqli_stmt_bind_param($stmt, 'i', $nextId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        $conn->commit();
        hpl_api_json(['ok' => true, 'message' => 'Reservation cancelled.']);
    }

    hpl_api_json(['ok' => false, 'message' => 'Unknown library action.'], 400);
} catch (mysqli_sql_exception $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('HPL member API database error: ' . $e->getMessage());
    hpl_api_json(['ok' => false, 'message' => 'The library action could not be completed. Please try again.'], 500);
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('HPL member API error: ' . $e->getMessage());
    hpl_api_json(['ok' => false, 'message' => 'The request could not be completed.'], 500);
}
